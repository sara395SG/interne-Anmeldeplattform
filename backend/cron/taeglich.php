<?php
/* 
* Tägliche Ausführung (Cron-Job). Wird einmal täglich von cron auf der VM gestartet 
* (Einrichtung: siehe docs/deployment.md)
*
* Cron ruft nur diese Datei auf. Sie ist der einzige Einstiegspunkt für alle täglichen Aufgaben.
*
* Dateien mit einzelnen Aufgaben enthalten nur Funktionen und keinen Code, der von selbst läuft. So passiert nichts, wenn jemand sie über den Browser aufruft.
*
* Aktuell nur ein Test: schreibt Datum und Uhrzeit in eine Textdatei.
*/

// Nur über die Kommandozeile ausführbar, nicht über den Browser
// PHP_SAPI == 'cli' bedeutet, dass es im Terminal ausgeführt wird
if (PHP_SAPI !== 'cli') {
    http_response_code(403);    // 403 = Zugriff verboten
    exit('Nur über die Kommandozeile ausführbar.');
}

date_default_timezone_set('Europe/Berlin');

//Ordner var/log/anmeldeplattform/ muss vorher angelegt werden (Siehe docs/deployment.md). Es liegt außerhalb von /var/www/html damit es nicht über den Browser abrufbar ist
$logDatei = '/var/log/anmeldeplattform/cron-test.txt';
$zeile = date('Y-m-d H:i:s') . PHP_EOL; //PHP_EOL --> Zeilenumbruch ("End Of Line")

// file_put_contents schreibt $zeile am Ende von $logDatei und gibt false zurück, wenn das schreiben fehlschlägt
if (file_put_contents($logDatei, $zeile, FILE_APPEND) === false) {
    fwrite(STDERR, "Konnte nicht in $logDatei schreiben.\n"); // Fehler landet in STDERR (/var/log/anmeldeplattform/cron-fehler.log)
    exit(1);
}
