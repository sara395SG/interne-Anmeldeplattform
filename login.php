
<?php

session_start();

// Datenbankverbindung herstellen
require __DIR__ . '/backend/db.php';

$meldung = '';

// Wurde das Login-Formular abgeschickt?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $passwort = $_POST['passwort'] ?? '';

    if ($email === '' || $passwort === '') {

        $meldung = 'Bitte E-Mail und Passwort eingeben.';

    } else {

        // Benutzer anhand der E-Mail-Adresse suchen
        $stmt = $pdo->prepare(
            "SELECT id, email, passwort_hash FROM benutzer WHERE email = :email"
        );

        $stmt->execute([
            'email' => $email
        ]);

        $benutzer = $stmt->fetch(PDO::FETCH_ASSOC);

        // Passwort überprüfen
        if ($benutzer && password_verify($passwort, $benutzer['passwort_hash'])) {
            // Benutzer in der Session speichern
            session_regenerate_id(true);
            $_SESSION['benutzer_id'] = $benutzer['id'];
            $_SESSION['benutzer_email'] = $benutzer['email'];

            $meldung = 'Login erfolgreich! Willkommen ' . $benutzer['email'] . '.';

        } else {

            $meldung = 'E-Mail-Adresse oder Passwort ist falsch.';

        }
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Anmelden – Anmeldeplattform</title>
</head>

<body>

    <h1>Anmeldung</h1>

    <form method="POST" action="login.php">

        <div>
            <label for="email">E-Mail:</label>
            <input
                type="email"
                id="email"
                name="email"
                required
            >
        </div>

        <br>

        <div>
            <label for="passwort">Passwort:</label>
            <input
                type="password"
                id="passwort"
                name="passwort"
                required
            >
        </div>

        <br>

        <button type="submit">Anmelden</button>

    </form>

    <?php if ($meldung !== ''): ?>
        <p>
            <?php echo htmlspecialchars($meldung); ?>
        </p>
    <?php endif; ?>

    <p>
        <a href="index.php">Zurück zur Startseite</a>
    </p>

</body>
</html>
