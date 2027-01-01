<?php
/* 
* Tägliche Ausführung (Cron-Job). Wird einmal täglich von cron auf der VM gestartet 
* (Einrichtung: siehe docs/deployment.md)
*
* Cron ruft nur diese Datei auf. Sie ist der einzige Einstiegspunkt für alle täglichen Aufgaben.
*
* Dateien mit einzelnen Aufgaben enthalten nur Funktionen und keinen Code, der von selbst läuft. So passiert nichts, wenn jemand sie über den Browser aufruft.
*/

// Nur über die Kommandozeile ausführbar, nicht über den Browser
// PHP_SAPI == 'cli' bedeutet, dass es im Terminal ausgeführt wird
if (PHP_SAPI !== 'cli') {
    http_response_code(403);    // 403 = Zugriff verboten
    exit('Nur über die Kommandozeile ausführbar.');
}

date_default_timezone_set('Europe/Berlin');

/*
* Zum testen, dass Cron funktioniert.
*
* Es wird das aktuelle Datum und Uhrzeit in /var/log/anmeldeplattform/cron-test.txt geschrieben.
*/

//Ordner var/log/anmeldeplattform/ muss vorher angelegt werden (Siehe docs/deployment.md). 
// Es liegt außerhalb von /var/www/html damit es nicht über den Browser abrufbar ist
$logDatei = '/var/log/anmeldeplattform/cron-test.txt';
$zeile = date('Y-m-d H:i:s') . PHP_EOL; //PHP_EOL --> Zeilenumbruch ("End Of Line")

// file_put_contents schreibt $zeile am Ende von $logDatei und gibt false zurück, wenn 
// das schreiben fehlschlägt
if (file_put_contents($logDatei, $zeile, FILE_APPEND) === false) {
    fwrite(STDERR, "Konnte nicht in $logDatei schreiben.\n"); 
    // Fehler landet in STDERR (/var/log/anmeldeplattform/cron-fehler.log)
    exit(1);
}


/*
* Aktives Semester abschließen.
*
* Ab semesterbeginn_datum (Standard: 1.4. für SoSe, 1.10. für WiSe) wird der Status 
* von "aktiv" auf "abgeschlossen" gesetzt.
* Ist cron an dem Tag ausgefallen, passiert es bei der nächsten Ausführung.
* Muss vor "Neues Semester anlegen" stehen, damit nie zwei Semester gleichzeitig aktiv sind.
*/

$heute = date("Y-m-d"); // Zum Testen zB: $heute = "2027-02-01";

$sql = "UPDATE semester SET status = 'abgeschlossen' WHERE status = 'aktiv' AND semesterbeginn_datum <= :heute";
$stmt = $pdo->prepare($sql);
$stmt->execute(["heute" => $heute]);


/*
* Neues Semester anlegen.
*
* Ab dem Anlegetag wird das neue Semester angelegt, falls es noch nicht existiert
* und noch nicht begonnen hat. Ist cron an dem Tag ausgefallen, passiert es bei der nächsten Ausführung.
*
* Alle Werte kommen aus der Tabelle standardeinstellungen (in Klammern die Standardwerte):
* - Anlegedatum: geplanter Anlegetag (SoSe: 1.2., WiSe: 1.8.), auch wenn cron ausgefallen ist.
*   Wann das Semester wirklich angelegt wurde, steht in angelegt_am (wird automatisch gesetzt)
* - Semesterbeginn (SoSe: 1.4., WiSe: 1.10.)
* - Aufforderung: Anlegedatum + 14 Tage (SoSe: 15.2., WiSe: 15.8.)
* - Meldefrist: Anlegedatum + 49 Tage (SoSe: 22.3., WiSe: 19.9.)
* - Abstände, Anzahl der Mails, Mindestanzahl GP und Mail-Schalter
*
* Der Status ist immer "aktiv".
*/

$heute = date("Y-m-d"); // Zum Testen zB: $heute = "2027-02-01";
$jahr = date("Y", strtotime($heute)); // Jahr zu $heute

// Standard Einstellungen holen (die Tabelle standardeinstellungen hat nur eine Zeile)
$standard = $pdo->query("SELECT * FROM standardeinstellungen")->fetch(PDO::FETCH_ASSOC);
$startSoSe = $jahr . "-" . $standard["sommersemester_anlege_tag"];
$beginnSoSe = $jahr . "-" . $standard["sommersemester_beginn_tag"];
$startWiSe = $jahr . "-" . $standard["wintersemester_anlege_tag"];
$beginnWiSe = $jahr . "-" . $standard["wintersemester_beginn_tag"];

// Herausfinden, ob gerade ein Semester angelegt werden soll (und deren Werte in Variablen speichern)
$semesterart = "";
if ($heute >= $startSoSe && $heute < $beginnSoSe) {
    $semesterart = "SoSe";
    $start = $startSoSe;    // geplanter Anlegetag, ab hier werden Aufforderung und Meldefrist berechnet
    $beginn = $beginnSoSe;
} elseif ($heute >= $startWiSe && $heute < $beginnWiSe) {
    $semesterart = "WiSe";
    $start = $startWiSe;    // geplanter Anlegetag, ab hier werden Aufforderung und Meldefrist berechnet
    $beginn = $beginnWiSe;
}

if ($semesterart !== "") { // nur ausgeführt, wenn ein Semester angelegt werden soll
    // nachschauen, ob es das Semester schon gibt
    $sql = "SELECT COUNT(*) FROM semester WHERE semesterart = :semesterart AND jahr = :jahr";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["semesterart" => $semesterart, "jahr" => $jahr]);

    if ($stmt->fetchColumn() == 0) { // nur ausgeführt, wenn es das Semester nicht gibt

        // Standardwerte übernehmen
        $aufforderung = date("Y-m-d", strtotime($start . " +" . $standard["aufforderung_nach_tagen"] . " days"));
        $meldefrist = date("Y-m-d", strtotime($start . " +" . $standard["meldefrist_nach_tagen"] . " days"));
        $erinnerung_abstand_tage = $standard["erinnerung_abstand_tage"];
        $max_aufforderung_und_erinnerungen = $standard["max_aufforderung_und_erinnerungen"];
        $ehemalige_betreuer_anschreiben_nach_tagen = $standard["ehemalige_betreuer_anschreiben_nach_tagen"];
        $mindestanzahl_betreuer_gp = $standard["mindestanzahl_betreuer_gp"];
        $mail_aufforderung_aktiv = $standard["mail_aufforderung_aktiv"];
        $mail_erinnerung_aktiv = $standard["mail_erinnerung_aktiv"];
        $mail_koordinatoren_warnung_aktiv = $standard["mail_koordinatoren_warnung_aktiv"];
        $mail_ehemalige_betreuer_aktiv = $standard["mail_ehemalige_betreuer_aktiv"];
        $mail_gp_warnung_aktiv = $standard["mail_gp_warnung_aktiv"];

        $sql = "INSERT INTO semester (
            semesterart,
            jahr,
            semesterbeginn_datum,
            status,
            anlege_datum,
            aufforderung_datum,
            meldefrist_datum,
            erinnerung_abstand_tage,
            max_aufforderung_und_erinnerungen,
            ehemalige_betreuer_anschreiben_nach_tagen,
            mindestanzahl_betreuer_gp,
            mail_aufforderung_aktiv,
            mail_erinnerung_aktiv,
            mail_koordinatoren_warnung_aktiv,
            mail_ehemalige_betreuer_aktiv,
            mail_gp_warnung_aktiv
            ) VALUES (
            :semesterart,
            :jahr,
            :semesterbeginn_datum,
            :status,
            :anlege_datum,
            :aufforderung_datum,
            :meldefrist_datum,
            :erinnerung_abstand_tage,
            :max_aufforderung_und_erinnerungen,
            :ehemalige_betreuer_anschreiben_nach_tagen,
            :mindestanzahl_betreuer_gp,
            :mail_aufforderung_aktiv,
            :mail_erinnerung_aktiv,
            :mail_koordinatoren_warnung_aktiv,
            :mail_ehemalige_betreuer_aktiv,
            :mail_gp_warnung_aktiv
        )";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "semesterart" => $semesterart,
            "jahr" => $jahr,
            "semesterbeginn_datum" => $beginn,
            "status" => "aktiv",
            "anlege_datum" => $start,
            "aufforderung_datum" => $aufforderung,
            "meldefrist_datum" => $meldefrist,
            "erinnerung_abstand_tage" => $erinnerung_abstand_tage,
            "max_aufforderung_und_erinnerungen" => $max_aufforderung_und_erinnerungen,
            "ehemalige_betreuer_anschreiben_nach_tagen" => $ehemalige_betreuer_anschreiben_nach_tagen,
            "mindestanzahl_betreuer_gp" => $mindestanzahl_betreuer_gp,
            "mail_aufforderung_aktiv" => $mail_aufforderung_aktiv,
            "mail_erinnerung_aktiv" => $mail_erinnerung_aktiv,
            "mail_koordinatoren_warnung_aktiv" => $mail_koordinatoren_warnung_aktiv,
            "mail_ehemalige_betreuer_aktiv" => $mail_ehemalige_betreuer_aktiv,
            "mail_gp_warnung_aktiv" => $mail_gp_warnung_aktiv
        ]);
    }
}
