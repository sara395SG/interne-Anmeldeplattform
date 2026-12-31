<?php

require_once __DIR__ . "/../backend/auth.php";

requireRole("Koordinator");

$fehler = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $aufforderung = $_POST["aufforderung"];
    $meldefrist = $_POST["meldefrist"];

    // check input given
    if ($meldefrist < $aufforderung) {
        // semester cannot be created/changes cannot be made because of temporal issues
        $fehler = "Die Meldefrist darf nicht vor der Aufforderung liegen.";
    } elseif (!isset($_POST["semester_id"])) {
        // new Semester was requested to be created

        // checks that there exists no other active semester
        $sql = "SELECT COUNT(*) FROM semester WHERE status = 'aktiv'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        if ($stmt->fetchColumn() > 0) {
            $fehler = "Es ist noch ein Semester aktiv.";
        }

        // checks that there is no semester for that type and year
        $sql = "SELECT COUNT(*) FROM semester WHERE semesterart = :semesterart AND jahr = :jahr";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["semesterart" => $_POST["semesterart"], "jahr" => $_POST["jahr"]]);
        
        if ($stmt->fetchColumn() > 0) {
            $fehler = "Dieses Semester gibt es schon.";
        }
    }

    if ($fehler === "") {
        // save new semester or requested changes in database
        if (isset($_POST["semester_id"])) {
            // Semester existed, but its Termine were changed
            $sql = "UPDATE semester SET aufforderung_datum = :aufforderung_datum, meldefrist_datum = :meldefrist_datum WHERE semester_id = :semester_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "aufforderung_datum" =>  $aufforderung, 
                "meldefrist_datum" =>$meldefrist,
                "semester_id" => $_POST["semester_id"]]);
        } else{
            // new Semester was created

            $semesterart = $_POST["semesterart"];
            $jahr = $_POST["jahr"];

            // calculate the beginning of the Semester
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
        </tr>
        <?php foreach ($termine as $termin): ?>
            <tr>
                <td><?php echo $termin["semesterart"] . " " . $termin["jahr"]; ?></td>
                <td><?php echo date("d.m.Y", strtotime($termin["aufforderung_datum"])); ?></td>
                <td><?php echo date("d.m.Y", strtotime($termin["meldefrist_datum"])); ?> </td>
                <td><?php echo $termin["status"]; ?> </td>
                <td>
                    <form method="GET" action="">
                        <button type="submit" name="aendern" value="<?php echo $termin["semester_id"]; ?>">Ändern</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td colspan="5">
                    <?php if (($_GET["aendern"] ?? "") == $termin["semester_id"]): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="semester_id" value="<?php echo $termin["semester_id"]; ?>">

                            <label>Aufforderung:
                                <input type="date" name="aufforderung" value="<?php echo $termin["aufforderung_datum"]; ?>" required>
                            </label>
                            <label>Meldefrist:
                                <input type="date" name="meldefrist" value="<?php echo $termin["meldefrist_datum"]; ?>" required>
                            </label>
                            <button type="submit">Speichern</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p>Hier können Sie neue Semester anlegen:</p>
                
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

        <button type="submit">Speichern</button>

    </form>

    <form action="koordinator.php" method="GET">
        <button type="submit">Zurück</button>
    </form>

    </main>
</body>
</html>