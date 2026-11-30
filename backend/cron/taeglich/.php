<?php
// Tägliche Aufgaben (Cron-Job, Issue 7). Wird von cron auf der VM aufgerufen, nicht über den Browser.
// Aktuell nur ein Test: schreibt Datum und Uhrzeit in eine Textdatei.

// Nur über die Kommandozeile ausführbar, nicht über den Browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Nur über die Kommandozeile ausführbar.');
}

date_default_timezone_set('Europe/Berlin');

$logDatei = '/var/log/anmeldeplattform/cron-test.txt';
$zeile = date('Y-m-d H:i:s') . PHP_EOL;

if (file_put_contents($logDatei, $zeile, FILE_APPEND) === false) {
    fwrite(STDERR, "Konnte nicht in $logDatei schreiben.\n");
    exit(1);
}
