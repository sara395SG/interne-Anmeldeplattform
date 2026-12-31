<?php

require_once __DIR__ . "/../backend/auth.php";

requireRole("Koordinator");

$fehler = "";

// das wird ausgeführt, wenn ein Formular ausgefüllt wurde. Dass kann sein weil ein Semester erstellt, geändert oder gelöscht werden soll
if (isset($_POST["loeschen"])) {
    // 1. Semester löschen. Hier enthält $_POST["loeschen"] das semester_id

    $sql = "DELETE FROM semester WHERE semester_id = :semester_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["semester_id" => $_POST["loeschen"]]);

    header("Location: termine.php");
    exit;

} elseif (isset($_POST["nachtragen"])) {
    // 2. Vergangenes Semester nachtragen (hier gibt es kein Aufforderungsdatum oder Meldefrist)

    // Daten nehmen
    $semesterart = $_POST["semesterart"];
    $jahr = $_POST["jahr"];

    // Anfang des Semesters berechnen
    if ($semesterart === "SoSe") {
        $beginn = $jahr . "-04-01";
    } else {
        $beginn = $jahr . "-10-01";
    }

    // nachschauen, ob das Semester schon existiert
    $sql = "SELECT COUNT(*) FROM semester WHERE semesterart = :semesterart AND jahr = :jahr";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["semesterart" => $_POST["semesterart"], "jahr" => $_POST["jahr"]]);
    if ($stmt->fetchColumn() > 0) {
        $fehler = "Dieses Semester gibt es schon.";
    }
    
    // nachschauen, dass das vergangene Semester in der Vergangenheit liegt
    if ($beginn >= date("Y-m-d")) {
        $fehler = "Dieses Semester hat noch nicht begonnen.";
    }

    if ($fehler === "") {
        $sql = "INSERT INTO semester (semesterart, jahr, semesterbeginn_datum, status) VALUES (:semesterart, :jahr, :semesterbeginn_datum, :status)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "semesterart" => $_POST["semesterart"],
            "jahr" => $_POST["jahr"],
            "semesterbeginn_datum" => $beginn,
            "status" => "importiert"]);

        header("Location: termine.php");
        exit;
    }

} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 3. Neues Semester anlegen oder Termine ändern

    $aufforderung = $_POST["aufforderung"];
    $meldefrist = $_POST["meldefrist"];

    //nachschauen, dass die eingegebenen Daten korrekt sind
    if ($meldefrist < $aufforderung) {
        $fehler = "Die Meldefrist darf nicht vor der Aufforderung liegen.";
    } elseif (!isset($_POST["semester_id"])) {
        // neues Semester soll erstellt werden

        // nachschauen, dass es keine aktive Semester gibt
        $sql = "SELECT COUNT(*) FROM semester WHERE status = 'aktiv'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        if ($stmt->fetchColumn() > 0) {
            $fehler = "Es ist noch ein Semester aktiv. Geplante Semester sind nicht vorgesehen, sie werden automatisch erzeugt, wenn es Zeit ist.";
        }

        // nachschauen, dass es dieses Semester noch nicht gibt
        $sql = "SELECT COUNT(*) FROM semester WHERE semesterart = :semesterart AND jahr = :jahr";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["semesterart" => $_POST["semesterart"], "jahr" => $_POST["jahr"]]);
        
        if ($stmt->fetchColumn() > 0) {
            $fehler = "Dieses Semester gibt es schon.";
        }
    }

    if ($fehler === "") {
        // Semester speichern
        if (isset($_POST["semester_id"])) {
            // Semester existierte schon, Termine wurden geändert
            $sql = "UPDATE semester SET aufforderung_datum = :aufforderung_datum, meldefrist_datum = :meldefrist_datum, max_aufforderung_und_erinnerungen = :max_aufforderung_und_erinnerungen, erinnerung_abstand_tage = :erinnerung_abstand_tage, ehemalige_betreuer_anschreiben_nach_tagen = :ehemalige_betreuer_anschreiben_nach_tagen WHERE semester_id = :semester_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "aufforderung_datum" =>  $aufforderung, 
                "meldefrist_datum" =>$meldefrist,
                "max_aufforderung_und_erinnerungen" => $_POST["anzahl_mails"],
                "erinnerung_abstand_tage" => $_POST["erinnerung"],
                "ehemalige_betreuer_anschreiben_nach_tagen" => $_POST["ehemalige"],
                "semester_id" => $_POST["semester_id"]]);
        } else{
            // neues Semester wurde erstellt

            $semesterart = $_POST["semesterart"];
            $jahr = $_POST["jahr"];

            // Anfang des Semesters berechnen
            if ($semesterart === "SoSe") {
                $beginn = $jahr . "-04-01";
            } else {
                $beginn = $jahr . "-10-01";
            }

            $sql = "INSERT INTO semester (semesterart, jahr, semesterbeginn_datum, status, anlege_datum, aufforderung_datum, meldefrist_datum) VALUES (:semesterart, :jahr, :semesterbeginn_datum, :status, :anlege_datum, :aufforderung_datum, :meldefrist_datum)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "semesterart" => $semesterart, 
                "jahr" => $jahr, 
                "semesterbeginn_datum" => $beginn,
                "status" => "aktiv", 
                "anlege_datum" => date("Y-m-d"), 
                "aufforderung_datum" =>  $aufforderung, 
                "meldefrist_datum" =>$meldefrist]);
        }

        // Refresh
        header("Location: termine.php");
        exit;
    }
}

// existierende Semester nehmen um die in der Tabelle zu zeigen
$sql = "SELECT * FROM semester ORDER BY semesterbeginn_datum DESC";
$termine = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">
<head>

    <!-- Defines the character encoding as UTF-8.
         This ensures that German special characters are displayed correctly. -->
    <meta charset="UTF-8">

    <!-- Makes the website responsive and adapts its layout
         to different screen sizes, especially mobile devices. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Defines the title displayed in the browser tab. -->
    <title>Anmeldeplattform</title>

    <!-- Includes the external CSS file responsible for the page's styling. -->
    <link rel="stylesheet" href="../frontend/css/style.css">

</head>


<body>
    <main>

    <form action="koordinator.php" method="GET" class="zurueck">
        <button type="submit">Zurück zur Startseite</button>
    </form>

    <h1>Termine</h1>

    <?php if ($fehler !== ""): ?>
        <p class="error"><?php echo $fehler; ?></p>
    <?php endif; ?>

    <p>Gespeicherte Semester:</p>

    <table>
        <tr>
            <th>Semester</th>
            <th>Aufforderung</th>
            <th>Meldefrist</th>
            <th>Status</th>
            <th></th>
            <th></th>
        </tr>
        <?php foreach ($termine as $termin): ?>
            <tr>
                <td><?php echo $termin["semesterart"] . " " . $termin["jahr"]; ?></td>
                <td><?php echo $termin["aufforderung_datum"] ? date("d.m.Y", strtotime($termin["aufforderung_datum"])) : "–"; ?></td>
                <td><?php echo $termin["meldefrist_datum"] ? date("d.m.Y", strtotime($termin["meldefrist_datum"])) : "–"; ?></td>
                <td><?php echo $termin["status"]; ?> </td>
                <td>
                    <?php if ($termin["status"] !== "importiert"): ?>
                        <form method="GET" action="">
                            <button type="submit" name="aendern" value="<?php echo $termin["semester_id"]; ?>">Ändern</button>
                        </form>
                    <?php endif; ?>
                    </td>
                    <td>
                    <form method="POST" action="" onsubmit="return confirm('Semester wirklich löschen? Alle Daten der angemeldeten Betreuer werden auch gelöscht.');">
                        <button type="submit" name="loeschen" value="<?php echo $termin["semester_id"]; ?>">Löschen</button>
                    </form>
                </td>
            </tr>
            <?php if (($_GET["aendern"] ?? "") == $termin["semester_id"]): ?>
                <tr>
                    <td colspan="6">
                        <form method="POST" action="" class="formular">
                            <input type="hidden" name="semester_id" value="<?php echo $termin["semester_id"]; ?>">

                            <label>Aufforderung:</label>
                            <input type="date" name="aufforderung" value="<?php echo $termin["aufforderung_datum"]; ?>" required>
                            
                            <label>Meldefrist:</label>
                            <input type="date" name="meldefrist" value="<?php echo $termin["meldefrist_datum"]; ?>" required>
                            
                            <label>Anzahl Mails an AGL (Aufforderung und Erinnerungen):</label>
                            <input type="number" name="anzahl_mails" min="1" max="100" value="<?php echo $termin["max_aufforderung_und_erinnerungen"]; ?>" required>

                            <label>Tage zwischen Erinnerungen:</label>
                            <input type="number" name="erinnerung" min="1" max="365" value="<?php echo $termin["erinnerung_abstand_tage"]; ?>" required>
                            
                            <label>Tage nach der letzten Erinnerung bis zum Anschreiben ehemaliger Betreuer:innen:</label>
                            <input type="number" name="ehemalige" min="1" max="365" value="<?php echo $termin["ehemalige_betreuer_anschreiben_nach_tagen"]; ?>" required>
                                                       
                            <button type="submit">Speichern</button>
                        </form>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>

    <hr>

    <h3>Neues Semester anlegen</h3>
    <p>Hier können Sie ein neues Semester anlegen. Das ist nur möglich, wenn gerade kein Semester aktiv ist. Die Termine des aktiven Semesters können Sie oben über „Ändern“ anpassen.</p>
                
    <form method="POST" action="" class="formular">

        <label for="semesterart">Semester:</label>
        <select id="semesterart" name="semesterart" required>
            <option value="SoSe">Sommersemester</option>
            <option value="WiSe">Wintersemester</option>
        </select>

        <label for="jahr">Jahr:</label>
        <input type="number" id="jahr" name="jahr" min="2025" max="3000" required> 

        <label for="aufforderung">Aufforderung:</label>
        <input type="date" id="aufforderung" name="aufforderung" required>

        <label for="meldefrist">Meldefrist:</label>
        <input type="date" id="meldefrist" name="meldefrist" required>

        <button type="submit">Anlegen</button>

    </form>

    <hr>

    <h3>Vergangene Semester nachtragen</h3>
    <p>Hier können Sie ein vergangenes Semester nachtragen (Aufforderung und Meldefrist sind deswegen nicht nötig):</p>

    <form method="POST" action="" class="formular">
        <label for="alt-semesterart">Semester:</label>
        <select id="alt-semesterart" name="semesterart" required>
            <option value="SoSe">Sommersemester</option>
            <option value="WiSe">Wintersemester</option>
        </select>

        <label for="alt-jahr">Jahr:</label>
        <input type="number" id="alt-jahr" name="jahr" min="2025" max="3000" required> 

        <button type="submit" name="nachtragen" value="1">Nachtragen</button>
    </form>

    <form action="koordinator.php" method="GET">
        <button type="submit">Zurück zur Startseite</button>
    </form>

    </main>
</body>
</html>