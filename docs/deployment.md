# Deployment auf der Instituts-VM

Diese Anleitung beschreibt, wie die Anwendung auf der VM des Instituts eingerichtet und aktualisiert wird.

Zugangsdaten stehen nicht im öffentlichen Repository und werden vom Auftraggeber vergeben. In den Befehlen müssen daher die Platzhalter `VM-IP`, `BENUTZERNAME` und `INSTITUTSRECHNER` durch die echten Werte ersetzt werden.

## Umgebung

- Betriebssystem der VM: Linux Mint 22 (basiert auf Ubuntu 24.04)
- Webserver: Apache 2.4 mit PHP 8.3 (über das Apache-Modul `libapache2-mod-php`)
- Installationsordner: `/var/www/html/anmeldeplattform`
- Adresse im Browser: `http://VM-IP/anmeldeplattform/`
- Die VM ist nur aus dem Institutsnetz bzw. per VPN erreichbar. Aus dem übrigen TU-Netz (z. B. eduroam) und aus dem Internet ist sie nicht erreichbar.
- Datenbank: MariaDB 10.11, Datenbank `interne_anmeldeplattform`, Benutzer `anmeldeplattform@localhost`
- Tägliche Ausführung: cron startet `backend/cron/taeglich.php` jeden Tag um 06:30 Uhr als Benutzer `www-data` (siehe [„Tägliche Ausführung (Cron-Job)“](#tägliche-ausführung-cron-job))

## Inhalt
- [Verbindung zur VM](#verbindung-zur-vm)
- [Ersteinrichtung](#ersteinrichtung)
- [Datenbank einrichten](#datenbank-einrichten)
- [E-Mail-Versand einrichten](#e-mail-versand-einrichten)
- [Manuell auf die Datenbank zugreifen](#manuell-auf-die-datenbank-zugreifen)
- [Update der Anwendung](#update-der-anwendung)
  - [Bibliotheken (Composer)](#bibliotheken-composer)
- [Tägliche Ausführung (Cron-Job)](#tägliche-ausführung-cron-job)
  - [Einrichtung](#einrichtung)
  - [Kontrolle](#kontrolle)
- [System aktualisieren](#system-aktualisieren)
- [Hinweise für die Entwicklung](#hinweise-für-die-entwicklung)

## Verbindung zur VM

Mit VPN-Zugang verbindet man sich direkt:

```
ssh -CX BENUTZERNAME@VM-IP
```

Ohne VPN verbindet man sich zuerst mit einem Rechner im Institutsnetz und von dort mit der VM:

```
ssh -CX BENUTZERNAME@INSTITUTSRECHNER
```
```
ssh -CX BENUTZERNAME@VM-IP
```

Beim Benutzernamen wird zwischen Groß- und Kleinschreibung unterschieden. Er muss genau so geschrieben werden, wie er vergeben wurde.

Verbindung beenden mit `exit` (ohne VPN zweimal: einmal für die VM, einmal für den Institutsrechner).

Für die Anwendung im Browser ist keine SSH-Verbindung nötig. Es reicht, im Institutsnetz oder mit VPN verbunden zu sein.

## Ersteinrichtung

Nur nötig, wenn die Anwendung auf einer VM installiert wird, auf der sie noch nicht läuft. Auf der aktuellen Instituts-VM ist das bereits erledigt, dort reicht [„Update der Anwendung“](#update-der-anwendung).

1. Mit der VM verbinden (siehe [„Verbindung zur VM“](#verbindung-zur-vm)).

2. System aktualisieren wie unter [„System aktualisieren“](#system-aktualisieren) beschrieben. Grund: Sicherheitsupdates, und neue Pakete lassen sich auf einem aktuellen System problemlos installieren.

3. Benötigte Software installieren:
   ```
   sudo apt install apache2 php libapache2-mod-php git
   ```
   - `apache2`: Webserver, beantwortet die Anfragen vom Browser. Startet automatisch mit der VM.
   - `php`: führt den PHP-Code aus.
   - `libapache2-mod-php`: Modul, das Apache und PHP verbindet.
   - `git`: holt den Code aus dem GitHub-Repository und wird für Updates gebraucht.

4. Prüfen, ob Apache läuft:
   ```
   curl -I http://localhost
   ```
   Die erste Zeile muss `HTTP/1.1 200 OK` sein.

5. Git repository clonen (wird gespeichert in `/var/www/html/`):
   ```
   sudo git clone https://github.com/sara395SG/interne-Anmeldeplattform.git /var/www/html/anmeldeplattform
   ```
6. Composer und die Bibliotheken installieren (siehe [„Bibliotheken (Composer)“](#bibliotheken-composer)):
   ```
   sudo apt install composer
   ```
   ```
   cd /var/www/html/anmeldeplattform
   ```
   ```
   sudo composer install --no-dev
   ```
7. Datenbank einrichten, wie unter [„Datenbank einrichten“](#datenbank-einrichten) beschrieben.
8. E-Mail-Versand einrichten, wie unter [„E-Mail-Versand einrichten“](#e-mail-versand-einrichten) beschrieben.
9. Im Browser `http://VM-IP/anmeldeplattform/` öffnen. Die Startseite der Anwendung muss erscheinen.
10. Tägliche Ausführung einrichten wie unter [„Tägliche Ausführung (Cron-Job) - Einrichtung“](#einrichtung) beschrieben.

## Datenbank einrichten

Nur bei der Ersteinrichtung nötig.

1. Datenbankserver und PHP-Erweiterungen installieren:
   ```
   sudo apt install mariadb-server php-mysql php-mbstring
   ```
   ```
   sudo systemctl restart apache2
   ```
   - `mariadb-server`: Datenbankserver. Startet automatisch mit der VM.
   - `php-mysql`: enthält `pdo_mysql`, damit PHP mit der Datenbank kommunizieren kann.
   - `php-mbstring`: wird für Texte mit Umlauten benötigt.
   - Apache lädt PHP-Erweiterungen nur beim Start, deshalb der Neustart.

2. Datenbank und Datenbankbenutzer anlegen. Mit `sudo mariadb` meldet man sich als Administrator (root) an, dafür ist kein Datenbank-Passwort nötig:
   ```
   sudo mariadb
   ```
   ```sql
   CREATE DATABASE interne_anmeldeplattform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```
   CREATE USER 'anmeldeplattform'@'localhost' IDENTIFIED BY 'PASSWORT';
   ```
   ```
   GRANT SELECT, INSERT, UPDATE, DELETE ON interne_anmeldeplattform.* TO 'anmeldeplattform'@'localhost';
   ```
   ```
   EXIT;
   ```
   - `PASSWORT` durch ein sicheres Passwort ersetzen. Es steht danach nur in `config.php` auf der VM (siehe Schritt 4) und darf nie ins Repository.
   - `@localhost`: Der Benutzer kann sich nur von der VM selbst aus anmelden. Die Anwendung läuft auf derselben VM, deshalb reicht das. Selbst mit dem Passwort kann sich niemand von einem anderen Rechner aus anmelden.
   - Der Benutzer darf nur Daten lesen, einfügen, ändern und löschen, aber keine Tabellen anlegen oder löschen. So kann auch ein Fehler in der Anwendung die Tabellen nicht zerstören.

3. Tabellen anlegen:
   ```
   cd /var/www/html/anmeldeplattform
   ```
   ```
   sudo mariadb interne_anmeldeplattform < database/database.sql
   ```
   Prüfen:
   ```
   sudo mariadb interne_anmeldeplattform -e "SHOW TABLES;"
   ```
   Es müssen neun Tabellen angezeigt werden: `abwesenheit`, `ag`, `ag_angabe_je_semester`, `benutzer`, `betreuer`, `cron_status`, `mail_protokoll`, `semester`, `standardeinstellungen`.

4. Konfigurationsdatei anlegen und die Zugangsdaten eintragen:
   ```
   sudo cp config.example.php config.php
   ```
   ```
   sudo nano config.php
   ```
   Als Benutzer `anmeldeplattform` und als Passwort das Passwort aus Schritt 2 eintragen.
   Auch die Base-URL eintragen, was in der Instituts-VM gerade `/anmeldeplattform` ist.
   Speichern mit Strg+O und Enter, beenden mit Strg+X.

   Danach die Leserechte einschränken:
   ```
   sudo chown root:www-data config.php
   ```
   ```
   sudo chmod 640 config.php
   ```
   So können nur root und Apache (`www-data`) die Datei lesen, andere Benutzer der VM nicht. `config.php` steht in der `.gitignore` und wird von `git pull` nicht verändert.

5. Koordinatoren-Accounts anlegen, für jeden Koordinator einmal (aktuell zwei):
   ```
   cd /var/www/html/anmeldeplattform
   ```
   ```
   sudo php scripts/koordinator-anlegen.php "Vorname Nachname" name@example.org
   ```
   - `sudo` ist nötig, weil nur root und Apache `config.php` lesen dürfen (siehe Schritt 4).
   - Das Skript zeigt das Passwort nur einmal an. In der Datenbank steht nur der Hash. Das Passwort sofort notieren und dem Koordinator geben.
   - Danach kann sich der Koordinator unter `http://VM-IP/anmeldeplattform/` anmelden.

## E-Mail-Versand einrichten

Nur bei der Ersteinrichtung nötig und wenn sich das Mailkonto ändert.

Die Anwendung verschickt E-Mails (z. B. Aufforderungen und Erinnerungen) über den Mailserver des Instituts. Die Zugangsdaten stehen in `config.php` (angelegt unter [„Datenbank einrichten“](#datenbank-einrichten), Schritt 4).

1. Die Mail-Felder in `config.php` ausfüllen:
   ```
   cd /var/www/html/anmeldeplattform
   ```
   ```
   sudo nano config.php
   ```
   Was in jedes Feld gehört, steht als Kommentar in `config.example.php`. Speichern mit Strg+O und Enter, beenden mit Strg+X.

   Welches Konto endgültig verwendet wird (z. B. eine NoReply-Adresse des Instituts), ist noch nicht festgelegt. Bis dahin tragen wir zum Testen unser eigenes Konto ein.

2. Test-E-Mail verschicken:
   ```
   sudo php scripts/test_email.php EMPFAENGER
   ```
   - `EMPFAENGER` durch die eigene E-Mail-Adresse ersetzen.
   - `sudo` ist nötig, weil nur root und Apache `config.php` lesen dürfen (siehe [„Datenbank einrichten“](#datenbank-einrichten), Schritt 4).
   - Bei `Test-E-Mail erfolgreich gesendet.` hat der Mailserver die Mail angenommen. Danach prüfen, ob sie angekommen ist (ggf. im Spam-Ordner).
   - Optional: Mit `sudo -u www-data php scripts/test_email.php EMPFAENGER` läuft das Skript als Apache-Benutzer, so wie später die Anwendung und der Cron-Job. So prüft man zusätzlich, ob `www-data` die Datei `config.php` lesen darf.

## Manuell auf die Datenbank zugreifen

Als Administrator (kein Datenbank-Passwort nötig):
```
sudo mariadb interne_anmeldeplattform
```
Oder als Benutzer der Anwendung (mit den Rechten, die auch die Anwendung hat):
```
mariadb -u anmeldeplattform -p interne_anmeldeplattform
```
Das Passwort steht in `config.php`:
```
sudo cat /var/www/html/anmeldeplattform/config.php
```
Beenden mit `EXIT;`.

## Update der Anwendung

So wird die (bereits eingerichtete) VM auf den aktuellen Stand des `main`-Branches gebracht:

1. Mit der VM verbinden (siehe [„Verbindung zur VM“](#verbindung-zur-vm)).

2. In den Installationsordner wechseln und die neue Version von GitHub holen:
   ```
   cd /var/www/html/anmeldeplattform
   ```
   ```
   sudo git pull
   ```
   `git pull` lädt nur die Änderungen seit dem letzten Update. `sudo` ist nötig, weil der Ordner dem Administrator (root) gehört. Aus demselben Grund müssen auch andere git-Befehle in diesem Ordner mit `sudo` ausgeführt werden, sonst meldet git `dubious ownership`.

3. Prüfen, ob die VM den aktuellen Stand hat:
   ```
   sudo git status
   ```
   Die Ausgabe muss enthalten:
   - `Ihr Branch ist auf demselben Stand wie 'origin/main'.` → die VM hat denselben Stand wie `main` auf GitHub.
   - `nichts zu committen, Arbeitsverzeichnis unverändert` → auf der VM wurde nichts von Hand geändert.

   Steht dort etwas anderes (z. B. `Changes not staged for commit`), wurden Dateien direkt auf der VM bearbeitet. Dann nichts löschen, sondern im Team klären, woher die Änderungen kommen.

4. Im Browser `http://VM-IP/anmeldeplattform/` öffnen. Die Änderungen müssen sichtbar sein.

5. Verbindung beenden mit `exit`.
   
**Extra:** Wenn in der Ausgabe von `git pull` die Datei `database/database.sql` auftaucht, passt die Datenbank auf der VM nicht mehr zum Code. `database.sql` legt nur Tabellen an und ändert keine bestehenden, und der Benutzer `anmeldeplattform` darf absichtlich keine Tabellen ändern. Solange nur fiktive Daten in der Datenbank stehen, die Datenbank als Administrator löschen und neu anlegen (dabei gehen alle Daten verloren):

```
sudo mariadb -e "DROP DATABASE interne_anmeldeplattform; CREATE DATABASE interne_anmeldeplattform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

```
sudo mariadb interne_anmeldeplattform < database/database.sql
```

Der Benutzer `anmeldeplattform` und seine Rechte bleiben dabei erhalten, `config.php` muss nicht geändert werden.

Testdateneinträge hinzufügen:
```
sudo mariadb interne_anmeldeplattform < database/testInsertInto.sql
```

**Extra:** Um eine andere Branch auf der VM zu testen, folgende Befehle im Installationsordner ausführen (`BRANCH-NAME` durch den Namen der Branch ersetzen):

```
sudo git fetch
```
```
sudo git switch BRANCH-NAME
```
```
sudo git pull
```
Danach die VM immer wieder auf `main` zurückstellen:
```
sudo git switch main
```
```
sudo git pull
```

### Bibliotheken (Composer)

Die Anwendung verwendet PHPMailer für den E-Mail-Versand. Die Bibliotheken liegen im Ordner `vendor/`, der nicht im Repository liegt. Deshalb müssen sie auf der VM mit Composer installiert werden:

- einmalig Composer installieren: `sudo apt install composer`
- nach jedem Update, bei dem in der Ausgabe von `git pull` die Datei `composer.json` oder `composer.lock` auftaucht, im Installationsordner ausführen:

  ```
  sudo composer install --no-dev
  ```
  `--no-dev` installiert nur die Bibliotheken unter `require` und lässt die Test-Bibliotheken weg. Composer warnt, dass es als root läuft, und fragt `Continue as root/super user [yes]?`. Mit Enter bestätigen.

## Tägliche Ausführung (Cron-Job)

Einige Aufgaben erledigt die Anwendung einmal täglich automatisch. Dafür startet das Programm cron auf der VM jeden Tag um 06:30 Uhr die Datei `backend/cron/taeglich.php`. Sie ist der einzige Einstiegspunkt für alle täglichen Aufgaben: Neue Aufgaben werden im Code in `taeglich.php` ergänzt, nicht als eigener Cron-Job.

Die Einstellung für cron (die „crontab“) liegt nicht im Repository, sondern nur auf der VM. Deshalb wird sie bei einer neuen Installation einmalig von Hand eingerichtet.

Aktuell schreibt `taeglich.php` zum Test nur Datum und Uhrzeit in die Datei `/var/log/anmeldeplattform/cron-test.txt`.

### Einrichtung

Nur bei der Ersteinrichtung nötig. cron ist auf Linux Mint vorinstalliert.

1. Mit der VM verbinden (siehe [Verbindung zur VM](#verbindung-zur-vm)).

2. Prüfen, ob cron läuft:
   ```
   systemctl status cron
   ```
   Dort muss `active (running)` stehen. Anzeige mit `q` beenden.

3. Prüfen, ob die Zeitzone stimmt, weil cron die Uhrzeit der VM verwendet:
   ```
   timedatectl
   ```
   Bei `Time zone` muss `Europe/Berlin` stehen. Falls nicht:
   ```
   sudo timedatectl set-timezone Europe/Berlin
   ```
   ```
   sudo systemctl restart cron
   ```
   cron liest die Zeitzone nur beim Start, deshalb der Neustart.

4. Ordner für die Log-Dateien anlegen und dem Benutzer `www-data` übergeben:
   ```
   sudo mkdir /var/log/anmeldeplattform
   ```
   ```
   sudo chown www-data:www-data /var/log/anmeldeplattform
   ```
   Der Ordner liegt außerhalb von `/var/www/html`, damit die Dateien nicht über den Browser abrufbar sind. `www-data` ist der Benutzer, mit dem Apache läuft. cron führt das Skript ebenfalls als `www-data` aus, deshalb muss ihm der Ordner gehören.

5. Das Skript einmal von Hand genau so ausführen, wie cron es aufruft:
   ```
   sudo -u www-data /usr/bin/php /var/www/html/anmeldeplattform/backend/cron/taeglich.php
   ```
   ```
   cat /var/log/anmeldeplattform/cron-test.txt
   ```
   Es muss eine Zeile mit dem aktuellen Datum und der Uhrzeit erscheinen. Funktioniert das hier nicht, funktioniert es auch mit cron nicht, und die Fehlermeldung ist hier direkt sichtbar.

6. Die tägliche Ausführung in die crontab von `www-data` eintragen:
   ```
   sudo crontab -u www-data -e
   ```
   Beim ersten Mal wird nach einem Editor gefragt: die Nummer eingeben, die neben `nano` steht. Am Ende der Datei folgende Zeile einfügen:
   ```
   30 6 * * * /usr/bin/php /var/www/html/anmeldeplattform/backend/cron/taeglich.php >> /var/log/anmeldeplattform/cron-fehler.log 2>&1
   ```
   Speichern mit Strg+O und Enter, beenden mit Strg+X. Danach muss `crontab: installing new crontab` erscheinen.

   Bedeutung der Zeile:
   - `30 6 * * *`: Minute, Stunde, Tag, Monat, Wochentag. Hier: Minute 30, Stunde 6, an jedem Tag, also täglich um 06:30 Uhr.
   - `/usr/bin/php .../taeglich.php`: führt das Skript aus. Die Pfade sind vollständig, weil cron nicht weiß, in welchem Ordner man sich befindet.
   - `>> .../cron-fehler.log 2>&1`: hängt Ausgaben und Fehlermeldungen an diese Datei an.

   Zum Testen kann statt `30 6 * * *` vorübergehend `*/2 * * * *` (alle 2 Minuten) eingetragen werden. Danach wieder auf `30 6 * * *` ändern und die Testdatei leeren:
   ```
   sudo truncate -s 0 /var/log/anmeldeplattform/cron-test.txt
   ```

7. Prüfen, ob die Zeile gespeichert wurde:
   ```
   sudo crontab -u www-data -l
   ```
   Die Zeile aus Schritt 6 muss am Ende stehen.

### Kontrolle

```
cat /var/log/anmeldeplattform/cron-test.txt
```
Für jeden Tag muss genau eine Zeile mit Datum und 06:30 Uhr dastehen.

```
cat /var/log/anmeldeplattform/cron-fehler.log
```
Die Datei muss leer sein. Sie wird bei der ersten Ausführung durch cron angelegt. Existiert sie nicht, hat cron das Skript noch nie gestartet.

## System aktualisieren

Bei der Ersteinrichtung und danach ab und zu (z. B. einmal im Monat), damit die VM Sicherheitsupdates bekommt.

1. Updates installieren:
   ```
   sudo apt update
   ```
   ```
   sudo apt upgrade
   ```
   `apt update` lädt die Liste der verfügbaren Versionen, `apt upgrade` installiert die Updates.

2. Prüfen, ob ein Neustart nötig ist. Manche Updates (z. B. ein neuer Linux-Kernel) wirken erst nach einem Neustart. In dem Fall legt das System automatisch die Datei `/var/run/reboot-required` an. Ihren Inhalt anzeigen:
   ```
   cat /var/run/reboot-required
   ```
   - Ausgabe `Datei oder Verzeichnis nicht gefunden` (bzw. `No such file or directory`) → kein Neustart nötig.
   - Jede andere Ausgabe (z. B. `*** System restart required ***`) → Neustart nötig: `sudo reboot`. Die SSH-Verbindung bricht dabei ab. Etwa eine Minute warten und neu verbinden. Apache startet von selbst wieder.

## Hinweise für die Entwicklung

- Keine Passwörter oder Zugangsdaten ins Repository einchecken, da es öffentlich ist.
- Zugangsdaten stehen in `config.php`:
  - Im Browser wird die Datei ausgeführt, nicht angezeigt. Deshalb darf sie nichts ausgeben (kein `echo`).
  - Sie steht in der `.gitignore` und landet nicht im öffentlichen Repository.
  - Weitere Zugangsdaten ebenfalls dort eintragen.
- Dateien mit echten Daten (z. B. Datenbank-Sicherungen, CSV-Exporte) nicht im Installationsordner speichern, weil sie dort über den Browser abrufbar wären.
- Pfade zu CSS-, JS- und anderen Dateien im Code relativ angeben (z. B. `frontend/css/style.css`, nicht `/frontend/css/style.css`), weil die Anwendung in einem Unterordner liegt.
- Tägliche Aufgaben werden in `backend/cron/taeglich.php` unterhalb der Prüfung auf `PHP_SAPI` aufgerufen, nicht als eigener Cron-Job. Liegt eine Aufgabe in einer anderen Datei, enthält diese nur Funktionen, die `taeglich.php` aufruft, und keinen Code außerhalb von Funktionen.
