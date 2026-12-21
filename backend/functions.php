<?php

// PHPMailer-Klasse importieren (wird über Composer installiert).
use PHPMailer\PHPMailer\PHPMailer;

// Composer-Autoloader laden, damit PHPMailer gefunden wird.
// Der Ordner vendor/ liegt im Projektordner, eine Ebene über backend/.
require_once __DIR__ . '/../vendor/autoload.php';


// Erzeugt ein zufälliges Passwort aus 15 Zeichen (Buchstaben und Ziffern).
// random_int() ist kryptografisch sicher, im Gegensatz zu rand() oder mt_rand().
function passwordGen() {
    $characters = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
    $password = "";

    for ($i = 0; $i < 15; $i++) {
        $randomIndex = random_int(0, strlen($characters) - 1);
        $randomValue = $characters[$randomIndex];
        $password .= $randomValue;
    }

    return $password;
}

// Erzeugt ein zufälliges Passwort und gibt nur dessen Hash zurück.
// Der Hash wird in der Datenbank gespeichert, nie das Klartextpasswort.
function generateHashedPassword() {
    return password_hash(passwordGen(), PASSWORD_DEFAULT);
}


// Lädt die Konfiguration (Datenbank- und Mail-Zugangsdaten) aus config.php.
// config.php steht NICHT im Repository (.gitignore), nur die Vorlage config.example.php.
// "static" sorgt dafür, dass die Datei pro Anfrage nur einmal gelesen wird.
function getConfig(): array
{
    static $config = null;

    if ($config === null) {
        $file = __DIR__ . '/../config.php';

        // Fehlt die Datei, wurde config.example.php nicht kopiert und ausgefüllt.
        if (!is_file($file)) {
            throw new RuntimeException('config.php fehlt (Vorlage: config.example.php).');
        }

        // config.php enthält "return [ ... ];" und gibt das Array direkt zurück.
        $config = require $file;
    }

    return $config;
}


// Verschickt eine E-Mail (Nur-Text) über den SMTP-Server aus config.php.
// Gibt true zurück, wenn der Server die Mail angenommen hat, sonst false.
// Die Funktion wirft nie eine Exception nach außen, damit die Anwendung bei
// Mailproblemen nicht abstürzt. Der Aufrufer prüft den Rückgabewert und zeigt
// bei false eine Fehlermeldung an.
function sendEmail(string $recipient, string $subject, string $body): bool
{
    // "true" aktiviert Exceptions in PHPMailer, damit Fehler im catch-Block landen.
    $mail = new PHPMailer(true);

    try {
        $config = getConfig();

        // Ohne Server oder Absender kann nichts verschickt werden.
        // Hier mit klarer Meldung abbrechen, statt später einen kryptischen SMTP-Fehler zu bekommen.
        if (($config['mail_host'] ?? '') === '' || ($config['mail_from'] ?? '') === '') {
            throw new RuntimeException('mail_host oder mail_from fehlt in config.php.');
        }

        // Standard 465 passt zu 'ssl' (siehe unten).
        $port = (int) ($config['mail_port'] ?? 465);
        $username = $config['mail_username'] ?? '';
        // Standard-Verschlüsselung passend zum Standard-Port 465.
        $encryption = $config['mail_encryption'] ?? 'ssl';

        // Verbindung über SMTP statt über die mail()-Funktion von PHP.
        $mail->isSMTP();
        $mail->Host = $config['mail_host'];

        // Anmeldung nur, wenn ein Benutzername eingetragen ist.
        // Für lokale Tests mit Mailpit (keine Anmeldung) einfach mail_username leer lassen.
        $mail->SMTPAuth = ($username !== '');
        $mail->Username = $username;
        $mail->Password = $config['mail_password'] ?? '';

        // Verschlüsselung:
        //   'ssl'  = SMTPS, von Anfang an verschlüsselt (meist Port 465)
        //   'tls'  = STARTTLS, wird nach dem Verbindungsaufbau aktiviert (meist Port 587)
        //   'none' = unverschlüsselt (nur für lokale Tests, z. B. Mailpit)
        $mail->SMTPSecure = match ($encryption) {
            'ssl'  => PHPMailer::ENCRYPTION_SMTPS,
            'tls'  => PHPMailer::ENCRYPTION_STARTTLS,
            'none' => false,
            default => PHPMailer::ENCRYPTION_STARTTLS,
        };

        // Bei 'none' darf PHPMailer nicht von sich aus auf TLS wechseln.
        $mail->SMTPAutoTLS = ($encryption !== 'none');
        $mail->Port = $port;

        // Nach 30 Sekunden aufgeben, damit Seiten nicht ewig hängen, wenn der Server nicht erreichbar ist.
        $mail->Timeout = 30;
        // Umlaute und Sonderzeichen korrekt übertragen.
        $mail->CharSet = 'UTF-8';

        // Absender (idealerweise eine NoReply-Adresse der IT) und Empfänger.
        // addAddress() prüft das Adressformat und wirft bei ungültiger Adresse eine Exception.
        $mail->setFrom($config['mail_from'], 'Anmeldeplattform Physikalische Praktika');
        $mail->addAddress($recipient);

        $mail->Subject = $subject;
        $mail->Body = $body;

        // send() gibt true zurück, wenn die Mail vom Server angenommen wurde.
        // Bei Fehlern (Server nicht erreichbar, falsches Passwort, ...) wirft PHPMailer eine Exception.
        return $mail->send();
    } catch (\Throwable $e) {
        // Technische Details nur ins Fehlerlog, nicht dem Nutzer anzeigen.
        // (Die Meldung enthält keine Passwörter.)
        error_log('E-Mail-Fehler: ' . $e->getMessage());
        return false;
    }
}
