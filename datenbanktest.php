
<?php

require __DIR__ . '/backend/db.php';

$meldung = '';
$fehler = '';
$activeTab = 'ag';

// Erlaubte Tabellen/Reiter
$tabs = ['ag', 'semester', 'benutzer', 'betreuer', 'versendete_mail'];

// Formular wurde abgeschickt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $table = $_POST['table'] ?? '';

    if (in_array($table, $tabs, true)) {
        $activeTab = $table;
    }

    try {

        switch ($table) {

            // --------------------------------
            // 1. ARBEITSGRUPPEN
            // --------------------------------

            case 'ag':

                $name = trim($_POST['name'] ?? '');

                if ($name === '') {
                    throw new Exception('Bitte einen Namen eingeben.');
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO ag (name) VALUES (:name)"
                );

                $stmt->execute(['name' => $name]);

                $meldung = 'Arbeitsgruppe erfolgreich hinzugefügt!';
                break;


            // --------------------------------
            // 2. SEMESTER
            // --------------------------------

            case 'semester':

                $bezeichnung = trim($_POST['bezeichnung'] ?? '');
                $anmeldung_start = $_POST['anmeldung_start'] ?? '';
                $stichtag = $_POST['stichtag'] ?? '';

                if ($bezeichnung === '' || $anmeldung_start === '') {
                    throw new Exception('Bitte alle Pflichtfelder ausfüllen.');
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO semester
                    (bezeichnung, anmeldung_start, stichtag)
                    VALUES (:bezeichnung, :anmeldung_start, :stichtag)"
                );

                $stmt->execute([
                    'bezeichnung' => $bezeichnung,
                    'anmeldung_start' => $anmeldung_start,
                    'stichtag' => $stichtag !== '' ? $stichtag : null
                ]);

                $meldung = 'Semester erfolgreich hinzugefügt!';
                break;


            // --------------------------------
            // 3. BENUTZER
            // --------------------------------

            case 'benutzer':

                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $passwort = $_POST['passwort'] ?? '';
                $rolle = $_POST['rolle'] ?? '';
                $ag_id = $_POST['ag_id'] ?? '';

                if ($name === '' || $email === '' || $passwort === '') {
                    throw new Exception('Bitte alle Pflichtfelder ausfüllen.');
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Bitte eine gültige E-Mail-Adresse eingeben.');
                }

                if (!in_array($rolle, ['AGL', 'KOORDINATOR'], true)) {
                    throw new Exception('Ungültige Benutzerrolle.');
                }

                if ($rolle === 'AGL' && $ag_id === '') {
                    throw new Exception('Eine AGL muss einer Arbeitsgruppe zugeordnet werden.');
                }

                $ag_id = $rolle === 'AGL' ? (int) $ag_id : null;

                // Passwort sicher hashen
                $passwort_hash = password_hash($passwort, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO benutzer
                    (name, email, passwort_hash, rolle, ag_id)
                    VALUES (:name, :email, :passwort_hash, :rolle, :ag_id)"
                );

                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'passwort_hash' => $passwort_hash,
                    'rolle' => $rolle,
                    'ag_id' => $ag_id
                ]);

                $meldung = 'Benutzer erfolgreich hinzugefügt!';
                break;


            // --------------------------------
            // 4. BETREUER
            // --------------------------------

            case 'betreuer':

                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $praktikum = $_POST['praktikum'] ?? '';
                $semester_id = (int) ($_POST['semester_id'] ?? 0);
                $ag_id = (int) ($_POST['ag_id'] ?? 0);

                if ($name === '' || $email === '' || $semester_id <= 0 || $ag_id <= 0) {
                    throw new Exception('Bitte alle Pflichtfelder ausfüllen.');
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Bitte eine gültige E-Mail-Adresse eingeben.');
                }

                if (!in_array($praktikum, ['', 'GP', 'FP'], true)) {
                    throw new Exception('Ungültige Praktikumsart.');
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO betreuer
                    (name, email, praktikum, semester_id, ag_id)
                    VALUES (:name, :email, :praktikum, :semester_id, :ag_id)"
                );

                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'praktikum' => $praktikum !== '' ? $praktikum : null,
                    'semester_id' => $semester_id,
                    'ag_id' => $ag_id
                ]);

                $meldung = 'Betreuer erfolgreich hinzugefügt!';
                break;


            // --------------------------------
            // 5. VERSENDETE E-MAILS
            // --------------------------------

            case 'versendete_mail':

                $benutzer_id = (int) ($_POST['benutzer_id'] ?? 0);
                $semester_id = (int) ($_POST['semester_id'] ?? 0);
                $typ = $_POST['typ'] ?? '';
                $ausgeloest_von = $_POST['ausgeloest_von'] ?? '';

                $erlaubteTypen = [
                    'AUFFORDERUNG',
                    'ERINNERUNG_1',
                    'ERINNERUNG_2',
                    'ERINNERUNG_3',
                    'EHEMALIGE_ANFRAGE',
                    'ERINNERUNG_MANUELL'
                ];

                if ($benutzer_id <= 0 || $semester_id <= 0) {
                    throw new Exception('Bitte Benutzer und Semester auswählen.');
                }

                if (!in_array($typ, $erlaubteTypen, true)) {
                    throw new Exception('Ungültiger E-Mail-Typ.');
                }

                if (!in_array($ausgeloest_von, ['AUTOMATISCH', 'MANUELL'], true)) {
                    throw new Exception('Ungültige Versandart.');
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO versendete_mail
                    (benutzer_id, semester_id, typ, gesendet_am, ausgeloest_von)
                    VALUES (:benutzer_id, :semester_id, :typ, NOW(), :ausgeloest_von)"
                );

                $stmt->execute([
                    'benutzer_id' => $benutzer_id,
                    'semester_id' => $semester_id,
                    'typ' => $typ,
                    'ausgeloest_von' => $ausgeloest_von
                ]);

                $meldung = 'E-Mail-Protokoll erfolgreich hinzugefügt!';
                break;


            default:
                throw new Exception('Unbekannter Tabellenbereich.');

        }

    } catch (Exception $e) {

        $fehler = $e->getMessage();

    } catch (PDOException $e) {

        error_log($e->getMessage());
        $fehler = 'Der Eintrag konnte nicht gespeichert werden. Prüfe deine Eingaben und die Datenbank.';
    }
}


// --------------------------------
// AUSWAHLMÖGLICHKEITEN LADEN
// --------------------------------

$arbeitsgruppen = $pdo->query(
    "SELECT id, name FROM ag ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

$semester = $pdo->query(
    "SELECT id, bezeichnung FROM semester ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$benutzer = $pdo->query(
    "SELECT id, name, email FROM benutzer ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Datenbankverwaltung</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 30px;
            background: #f4f4f4;
        }

        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h1 {
            margin-top: 0;
        }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            border-bottom: 2px solid #ddd;
            margin-bottom: 25px;
        }

        .tab-button {
            padding: 12px 16px;
            border: none;
            background: #eee;
            cursor: pointer;
            font-size: 15px;
            border-radius: 5px 5px 0 0;
        }

        .tab-button:hover {
            background: #ddd;
        }

        .tab-button.active {
            background: #245b8f;
            color: white;
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .submit-button {
            margin-top: 20px;
            padding: 12px 18px;
            background: #245b8f;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #17436c;
        }

        .meldung {
            padding: 12px;
            background: #d8f3dc;
            color: #155724;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .fehler {
            padding: 12px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .hinweis {
            color: #666;
            font-size: 14px;
        }

        .zurueck {
            display: inline-block;
            margin-top: 25px;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Datenbankverwaltung</h1>

    <p>Hier kannst du neue Einträge in die Datenbank einfügen.</p>

    <?php if ($meldung !== ''): ?>
        <div class="meldung">
            <?php echo htmlspecialchars($meldung); ?>
        </div>
    <?php endif; ?>

    <?php if ($fehler !== ''): ?>
        <div class="fehler">
            <?php echo htmlspecialchars($fehler); ?>
        </div>
    <?php endif; ?>


    <!-- REITER OBEN -->

    <div class="tabs">

        <button type="button" class="tab-button"
            data-tab="ag">Arbeitsgruppen</button>

        <button type="button" class="tab-button"
            data-tab="semester">Semester</button>

        <button type="button" class="tab-button"
            data-tab="benutzer">Benutzer</button>

        <button type="button" class="tab-button"
            data-tab="betreuer">Betreuer</button>

        <button type="button" class="tab-button"
            data-tab="versendete_mail">Versendete E-Mails</button>

    </div>


    <!-- -------------------------------- -->
    <!-- 1. ARBEITSGRUPPEN -->
    <!-- -------------------------------- -->

    <section id="tab-ag" class="tab-panel">

        <h2>Arbeitsgruppe hinzufügen</h2>

        <form method="POST">

            <input type="hidden" name="table" value="ag">

            <label for="ag_name">Name der Arbeitsgruppe</label>
            <input type="text" id="ag_name" name="name"
                maxlength="150" required>

            <button type="submit" class="submit-button">
                Arbeitsgruppe hinzufügen
            </button>

        </form>

    </section>


    <!-- -------------------------------- -->
    <!-- 2. SEMESTER -->
    <!-- -------------------------------- -->

    <section id="tab-semester" class="tab-panel">

        <h2>Semester hinzufügen</h2>

        <form method="POST">

            <input type="hidden" name="table" value="semester">

            <label for="bezeichnung">Semesterbezeichnung</label>
            <input type="text" id="bezeichnung" name="bezeichnung"
                maxlength="20" placeholder="z. B. WS 2026/27" required>

            <label for="anmeldung_start">Anmeldungsbeginn</label>
            <input type="date" id="anmeldung_start"
                name="anmeldung_start" required>

            <label for="stichtag">Stichtag</label>
            <input type="date" id="stichtag" name="stichtag">

            <p class="hinweis">
                Der Stichtag kann zunächst leer bleiben.
            </p>

            <button type="submit" class="submit-button">
                Semester hinzufügen
            </button>

        </form>

    </section>


    <!-- -------------------------------- -->
    <!-- 3. BENUTZER -->
    <!-- -------------------------------- -->

    <section id="tab-benutzer" class="tab-panel">

        <h2>Benutzer hinzufügen</h2>

        <form method="POST">

            <input type="hidden" name="table" value="benutzer">

            <label for="benutzer_name">Name</label>
            <input type="text" id="benutzer_name" name="name"
                maxlength="150" required>

            <label for="benutzer_email">E-Mail-Adresse</label>
            <input type="email" id="benutzer_email" name="email"
                maxlength="255" required>

            <label for="benutzer_passwort">Passwort</label>
            <input type="password" id="benutzer_passwort"
                name="passwort" required>

            <label for="rolle">Rolle</label>
            <select id="rolle" name="rolle" required>
                <option value="">Bitte auswählen</option>
                <option value="AGL">AGL</option>
                <option value="KOORDINATOR">Koordinator</option>
            </select>

            <label for="benutzer_ag_id">Arbeitsgruppe</label>
            <select id="benutzer_ag_id" name="ag_id">
                <option value="">Keine Arbeitsgruppe</option>

                <?php foreach ($arbeitsgruppen as $ag): ?>
                    <option value="<?php echo (int) $ag['id']; ?>">
                        <?php echo htmlspecialchars($ag['name']); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <p class="hinweis">
                AGL benötigen eine Arbeitsgruppe.
                Koordinatoren haben keine Arbeitsgruppe.
                Das Passwort wird automatisch gehasht gespeichert.
            </p>

            <button type="submit" class="submit-button">
                Benutzer hinzufügen
            </button>

        </form>

    </section>


    <!-- -------------------------------- -->
    <!-- 4. BETREUER -->
    <!-- -------------------------------- -->

    <section id="tab-betreuer" class="tab-panel">

        <h2>Betreuer hinzufügen</h2>

        <form method="POST">

            <input type="hidden" name="table" value="betreuer">

            <label for="betreuer_name">Name</label>
            <input type="text" id="betreuer_name" name="name"
                maxlength="150" required>

            <label for="betreuer_email">E-Mail-Adresse</label>
            <input type="email" id="betreuer_email" name="email"
                maxlength="255" required>

            <label for="praktikum">Praktikum</label>
            <select id="praktikum" name="praktikum">
                <option value="">Keine Präferenz</option>
                <option value="GP">Grundpraktikum (GP)</option>
                <option value="FP">Fortgeschrittenenpraktikum (FP)</option>
            </select>

            <label for="betreuer_semester">Semester</label>
            <select id="betreuer_semester" name="semester_id" required>

                <option value="">Bitte auswählen</option>

                <?php foreach ($semester as $s): ?>
                    <option value="<?php echo (int) $s['id']; ?>">
                        <?php echo htmlspecialchars($s['bezeichnung']); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="betreuer_ag">Arbeitsgruppe</label>
            <select id="betreuer_ag" name="ag_id" required>

                <option value="">Bitte auswählen</option>

                <?php foreach ($arbeitsgruppen as $ag): ?>
                    <option value="<?php echo (int) $ag['id']; ?>">
                        <?php echo htmlspecialchars($ag['name']); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="submit-button">
                Betreuer hinzufügen
            </button>

        </form>

    </section>


    <!-- -------------------------------- -->
    <!-- 5. VERSENDETE E-MAILS -->
    <!-- -------------------------------- -->

    <section id="tab-versendete_mail" class="tab-panel">

        <h2>Versendete E-Mail protokollieren</h2>

        <form method="POST">

            <input type="hidden" name="table" value="versendete_mail">

            <label for="mail_benutzer">Benutzer</label>
            <select id="mail_benutzer" name="benutzer_id" required>

                <option value="">Bitte auswählen</option>

                <?php foreach ($benutzer as $b): ?>
                    <option value="<?php echo (int) $b['id']; ?>">
                        <?php echo htmlspecialchars($b['name'] . ' (' . $b['email'] . ')'); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="mail_semester">Semester</label>
            <select id="mail_semester" name="semester_id" required>

                <option value="">Bitte auswählen</option>

                <?php foreach ($semester as $s): ?>
                    <option value="<?php echo (int) $s['id']; ?>">
                        <?php echo htmlspecialchars($s['bezeichnung']); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="mail_typ">E-Mail-Typ</label>
            <select id="mail_typ" name="typ" required>

                <option value="">Bitte auswählen</option>
                <option value="AUFFORDERUNG">Aufforderung</option>
                <option value="ERINNERUNG_1">Erinnerung 1</option>
                <option value="ERINNERUNG_2">Erinnerung 2</option>
                <option value="ERINNERUNG_3">Erinnerung 3</option>
                <option value="EHEMALIGE_ANFRAGE">Anfrage an ehemalige Betreuer</option>
                <option value="ERINNERUNG_MANUELL">Manuelle Erinnerung</option>

            </select>

            <label for="ausgeloest_von">Ausgelöst von</label>
            <select id="ausgeloest_von" name="ausgeloest_von" required>

                <option value="">Bitte auswählen</option>
                <option value="AUTOMATISCH">Automatisch</option>
                <option value="MANUELL">Manuell</option>

            </select>

            <p class="hinweis">
                Das Versanddatum wird automatisch auf den aktuellen
                Zeitpunkt gesetzt. Hier wird nur ein Protokolleintrag
                angelegt, keine tatsächliche E-Mail versendet.
            </p>

            <button type="submit" class="submit-button">
                E-Mail-Eintrag hinzufügen
            </button>

        </form>

    </section>


    <a class="zurueck" href="index.php">
        Zurück zur Startseite
    </a>

</div>


<!-- REITER-FUNKTION -->

<script>

    const tabButtons = document.querySelectorAll('.tab-button');
    const tabPanels = document.querySelectorAll('.tab-panel');

    function showTab(tabName) {

        tabButtons.forEach(button => {
            button.classList.toggle(
                'active',
                button.dataset.tab === tabName
            );
        });

        tabPanels.forEach(panel => {
            panel.classList.toggle(
                'active',
                panel.id === 'tab-' + tabName
            );
        });
    }

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            showTab(button.dataset.tab);
        });
    });

    // Nach dem Absenden bleibt der passende Reiter geöffnet.
    showTab(<?php echo json_encode($activeTab); ?>);

</script>

</body>
</html>
