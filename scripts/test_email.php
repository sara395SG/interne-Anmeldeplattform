<?php

/*
 * Manueller Test: verschickt eine Test-E-Mail.
 *
 * Aufruf (im Terminal, im Projektordner):
 *   php scripts/test_email.php EMPFAENGER
 * Beispiel:
 *   php scripts/test_email.php name@example.org
 *
 * Auf der VM:
 *   sudo -u www-data php scripts/test_email.php EMPFAENGER
 *
 * EMPFAENGER ist die Adresse, an die die Test-E-Mail geht.
 * Mailserver, Zugangsdaten und Absender müssen in config.php stehen
 * (Vorlage: config.example.php).
 */

// Nur im Terminal ausführbar. Sonst könnte auf der VM jeder das Skript
// im Browser aufrufen und Mails auslösen.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Dieses Skript kann nur im Terminal ausgeführt werden.');
}

// Lädt sendEmail() (und damit PHPMailer und die Konfiguration).
require_once __DIR__ . '/../backend/functions.php';

// Erstes Argument nach dem Skriptnamen = Empfängeradresse.
$recipient = $argv[1] ?? '';

// Ungültige oder fehlende Adresse: Hilfe anzeigen und mit Fehlercode 1 beenden.
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    echo "Bitte eine gültige Empfängeradresse angeben.\n";
    echo "Aufruf: php scripts/test_email.php EMPFAENGER\n";
    exit(1);
}

$ok = sendEmail(
    $recipient,
    'Test-E-Mail der Anmeldeplattform',
    "Dies ist eine Test-E-Mail der Anmeldeplattform Physikalische Praktika.\nWenn du sie siehst, funktioniert der Versand."
);

// Fehlermeldung statt Absturz, wenn der Versand scheitert (Akzeptanzkriterium 3).
if ($ok) {
    echo "Test-E-Mail erfolgreich gesendet.\n";
} else {
    echo "Test-E-Mail konnte nicht gesendet werden (Details im Fehlerlog).\n";
    exit(1);
}