<?php
/*
* Legt einen Koordinatoren-Account an. Wird bei der Installation einmal pro Koordinator im Terminal ausgeführt
* (Anleitung: siehe README.md und docs/deployment.md)
*
* Aufruf: php scripts/koordinator-anlegen.php "Vorname Nachname" name@example.org
*/

// Nur über die Kommandozeile ausführbar, nicht über den Browser.
// Sonst könnte sich jede Person, die die Adresse kennt, selbst einen Koordinatoren-Account anlegen
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Nur über die Kommandozeile ausführbar.');
}

require_once __DIR__ . '/../backend/db.php';        // stellt die Datenbankverbindung $pdo bereit
require_once __DIR__ . '/../backend/functions.php'; // enthält passwordGen()

// $argv enthält die Angaben aus dem Terminal: [0] = Dateiname, [1] = Name, [2] = E-Mail-Adresse
$name = trim($argv[1] ?? '');
$email = trim($argv[2] ?? '');

if ($name === '' || $email === '') {
    fwrite(STDERR, 'Aufruf: php scripts/koordinator-anlegen.php "Vorname Nachname" name@example.org' . PHP_EOL);
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Ungültige E-Mail-Adresse: $email" . PHP_EOL);
    exit(1);
}

// In der Datenbank wird nur der Hash gespeichert. Das Passwort selbst steht nur in dieser Variable
$passwort = passwordGen();

try {
    $stmt = $pdo->prepare(
        "INSERT INTO benutzer (name, email, passwort_hash, rolle) VALUES (:name, :email, :hash, 'Koordinator')"
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'hash' => password_hash($passwort, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $e) {
    // 1062 = Wert ist schon vorhanden (die E-Mail-Adresse muss eindeutig sein)
    if ($e->errorInfo[1] === 1062) {
        fwrite(STDERR, "Es gibt schon einen Account mit der E-Mail-Adresse $email." . PHP_EOL);
    } else {
        fwrite(STDERR, 'Der Account konnte nicht angelegt werden: ' . $e->getMessage() . PHP_EOL);
    }
    exit(1);
}

echo 'Koordinatoren-Account angelegt.' . PHP_EOL;
echo "E-Mail-Adresse: $email" . PHP_EOL;
echo "Passwort:       $passwort" . PHP_EOL;
echo 'Das Passwort wird nur jetzt angezeigt. Bitte sofort notieren.' . PHP_EOL;
