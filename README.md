# Interne Anmeldeplattform

Webanwendung, über die die Arbeitsgruppenleiter:innen eines Instituts ihre Mitarbeitenden als Betreuungspersonen für die Physikalischen Praktika anmelden. Die Anwendung erinnert automatisch an die Meldefrist und läuft auf einem institutsinternen Server.

Entwickelt im Rahmen des TPSE an der TU Darmstadt.

Diese README beschreibt, wie man die Anwendung auf dem eigenen Computer für die Entwicklung einrichtet. Wie die Anwendung auf der Instituts-VM eingerichtet, aktualisiert und gewartet wird, steht in [docs/deployment.md](docs/deployment.md).

## Inhalt

1. [Repository herunterladen](#1-repository-herunterladen)
2. [Anwendung starten](#2-anwendung-starten)
3. [Änderungen übernehmen](#3-änderungen-übernehmen)
   - [Änderungen anderer Teammitglieder herunterladen](#änderungen-anderer-teammitglieder-herunterladen)
   - [Neues Issue beginnen](#neues-issue-beginnen)
   - [Eigene Änderungen hochladen](#eigene-änderungen-hochladen)
   - [Pull Request erstellen](#pull-request-erstellen-wenn-das-issue-fertig-ist)
   - [Review und Merge (Reviewer)](#review-und-merge-reviewer)
   - [Wenn sich `main` in der Zwischenzeit geändert hat](#wenn-sich-main-in-der-zwischenzeit-geändert-hat)
4. [Datenbank lokal einrichten](#4-datenbank-lokal-einrichten)
5. [Bibliotheken (Composer)](#5-bibliotheken-composer)
   - [Composer installieren (einmalig)](#composer-installieren-einmalig)
   - [Bibliotheken installieren](#bibliotheken-installieren)
   - [Neue Bibliothek hinzufügen](#neue-bibliothek-hinzufügen)
   - [Bibliotheken aktualisieren](#bibliotheken-aktualisieren)
6. [Automatisierte Tests](#6-automatisierte-tests)
   - [Neuen Test schreiben](#neuen-test-schreiben)
   - [Automatische Ausführung mit GitHub Actions](#automatische-ausführung-mit-github-actions)
   - [Tests lokal ausführen (optional)](#tests-lokal-ausführen-optional)
7. [Tägliche Ausführung auf dem Server](#7-tägliche-ausführung-auf-dem-server)

## Voraussetzungen

- [XAMPP](https://www.apachefriends.org/de/index.html) mit Apache, PHP und MySQL
- [GitHub Desktop](https://desktop.github.com/)
- [Visual Studio Code](https://code.visualstudio.com/)

## 1. Repository herunterladen

1. GitHub Desktop öffnen.
2. **File → Clone repository…** auswählen.
3. Das Repository `interne-Anmeldeplattform` auswählen.
4. Als lokalen Speicherort den Ordner `C:\xampp\htdocs\TPSE_Webanwendung\interne-Anmeldeplattform` festlegen
   (macOS: `/Applications/XAMPP/xamppfiles/htdocs/TPSE_Webanwendung/interne-Anmeldeplattform`).
5. Auf **Clone** klicken.

## 2. Anwendung starten

1. XAMPP Control Panel öffnen.
2. Bei **Apache** und bei **MySQL** jeweils auf **Start** klicken.
3. Visual Studio Code öffnen.
4. Den Projektordner `interne-Anmeldeplattform` öffnen.
5. Im Browser folgende Adresse aufrufen:

   `http://localhost/TPSE_Webanwendung/interne-Anmeldeplattform/`

Die Anwendung wird über den lokalen Apache-Webserver ausgeführt, die Daten liegen in der lokalen MySQL/MariaDB-Datenbank. Beim ersten Start muss die Datenbank zuerst eingerichtet werden (siehe Abschnitt [Datenbank lokal einrichten](#4-datenbank-lokal-einrichten)).

## 3. Änderungen übernehmen

Niemand arbeitet direkt auf `main`. Jedes Issue wird in einer eigenen Branch umgesetzt und erst nach erfolgreichen Tests und einem Code Review in `main` übernommen. So bleibt `main` immer lauffähig.

### Änderungen anderer Teammitglieder herunterladen

1. GitHub Desktop öffnen.
2. Oben bei **Current branch** `main` auswählen.
3. **Fetch origin** anklicken.
4. Falls neue Änderungen vorhanden sind, **Pull origin** auswählen.
5. Falls sich `composer.json` oder `composer.lock` geändert hat: `composer install` ausführen (siehe Abschnitt [Bibliotheken (Composer)](#5-bibliotheken-composer)).

### Neues Issue beginnen

1. Zuerst die aktuellen Änderungen von `main` herunterladen (siehe oben).
2. **Branch → New branch…** auswählen.
3. Als Namen die Issue-Nummer und eine kurze Beschreibung eingeben, z. B. `12-csv-export`.
4. Auf **Create branch** klicken.
5. Auf **Publish branch** klicken, damit die Branch auch auf GitHub existiert.

### Eigene Änderungen hochladen

1. Prüfen, dass oben bei **Current branch** die eigene Branch ausgewählt ist (nicht `main`).
2. Dateien in Visual Studio Code bearbeiten und speichern.
3. In GitHub Desktop die Änderungen mit einer Beschreibung versehen.
4. **Commit to [Branch-Name]** anklicken.
5. **Push origin** anklicken. Regelmäßig pushen, z. B. am Ende jeder Arbeitssitzung. Bei jedem Push laufen die automatisierten Tests.

### Pull Request erstellen (wenn das Issue fertig ist)

1. In GitHub Desktop **Branch → Create pull request** auswählen. GitHub öffnet sich im Browser.
2. Prüfen, dass oben `base: main` ← `compare: [eigene Branch]` steht.
3. Einen Titel eingeben und ggf. Beschreibung.
4. Auf **Create pull request** klicken.
5. Warten, bis unten die Tests durchgelaufen sind (✓ grün oder ✗ rot). Bei ✗ den Fehler beheben, committen und erneut pushen.
6. Rechts bei **Reviewers** den Teammitglied auswählen, der dein Code reviewen soll, und ihm Bescheid geben.

### Review und Merge (Reviewer)

1. Im Pull Request unter **Files changed** den Code anhand der Code-Review-Checkliste prüfen (liegt im Team Drive).
2. Wenn etwas geändert werden muss: Kommentar schreiben (bzw. Kleinigkeiten selbst ändern). Die Autorin bzw. der Autor ändert den Code in derselben Branch und pusht erneut. Der Pull Request aktualisiert sich automatisch.
3. Wenn alles passt und die Tests grün sind: **Review changes → Approve**.
4. **Merge pull request** und **Confirm merge** anklicken.
5. **Delete branch** anklicken.
6. Auf dem GitHub-Projektboard den Status des Issues auf **Done** setzen.
7. In der Excel-Datei **Zeitmanagement** (liegt im Team Drive) im Blatt **Issues** eintragen, in welcher Iteration das Issue abgeschlossen wurde.

### Wenn sich `main` in der Zwischenzeit geändert hat

1. In GitHub Desktop die eigene Branch auswählen.
2. **Branch → Update from main** auswählen. Damit werden die neuen Änderungen aus `main` in die eigene Branch übernommen, die eigenen Änderungen bleiben erhalten.
3. Falls GitHub Desktop Konflikte meldet (zwei Personen haben dieselben Zeilen geändert): Dateien in Visual Studio Code öffnen, entscheiden, welche Version gilt, speichern und committen.
4. **Push origin** anklicken.

## 4. Datenbank lokal einrichten
### Voraussetzungen

- **Datenbankserver:** MariaDB 10.4+ oder MySQL ab 8.0.16 (entwickelt und getestet mit MariaDB 10.11)
- **PHP:** 8.3 (getestet) mit den Erweiterungen `pdo_mysql` und `mbstring`
- **Unter Windows** lässt sich beides z. B. mit [XAMPP](https://www.apachefriends.org/) installieren. Es enthält MariaDB, Apache, PHP und phpMyAdmin.

Das Schema verwendet den Zeichensatz `utf8mb4` mit der Collation `utf8mb4_unicode_ci`. Eine genaue Beschreibung der Tabellen steht in [`docs/datenbankschema.md`](docs/datenbankschema.md).

### 1. Datenbank anlegen

Datenbankserver starten (bei XAMPP im Control Panel bei „MySQL" auf „Start" klicken). Danach die leere Datenbank anlegen, entweder in phpMyAdmin (`http://localhost/phpmyadmin`, Reiter „SQL"):

```sql
CREATE DATABASE interne_anmeldeplattform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
oder auf der Kommandozeile:
Für Windows:
```
C:\xampp\mysql\bin\mysql.exe -u root -p
```
Für macOS:
```
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p
```
Bei der Passwortabfrage `ENTER` drücken, wenn `root` lokal kein Passwort hat. Dann im Prompt:
```sql
CREATE DATABASE interne_anmeldeplattform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Schema einspielen

**Variante A: phpMyAdmin**
1. Links die Datenbank `interne_anmeldeplattform` auswählen.
2. Reiter „Importieren" öffnen.
3. Die Datei `database/database.sql` auswählen, als Zeichensatz `utf-8` einstellen und auf „Importieren" klicken.

**Variante B: Kommandozeile**

Den Client im Projektordner öffnen, damit der Pfad `database/database.sql` gefunden wird: in GitHub Desktop **Repository → Open in Command Prompt** (macOS: **Open in Terminal**). Dann den Client direkt mit der Datenbank starten:

Für Windows:
```
C:\xampp\mysql\bin\mysql.exe -u root -p interne_anmeldeplattform
```
Für macOS:
```
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p interne_anmeldeplattform
```
Bei der Passwortabfrage `ENTER` drücken, wenn `root` lokal kein Passwort hat. Dann im Prompt:

```sql
source database/database.sql;
```

Die Redirect-Schreibweise `mysql ... < datei.sql` funktioniert in der Windows PowerShell nicht, deshalb hier `source`.

### 3. Prüfen

```sql
USE interne_anmeldeplattform;
SHOW TABLES;
```

Es müssen neun Tabellen angezeigt werden: `abwesenheit`, `ag`, `ag_angabe_je_semester`, `benutzer`, `betreuer`, `cron_status`, `mail_protokoll`, `semester`, `standardeinstellungen`.

### 4. Datenbankbenutzer anlegen (empfohlen auf der VM, optional auf dem eigenen Computer)

Statt mit `root` sollte die Anwendung mit einem eigenen Benutzer mit eingeschränkten Rechten arbeiten:

```sql
CREATE USER 'anmeldeplattform'@'localhost' IDENTIFIED BY '<sicheres-passwort>';
GRANT SELECT, INSERT, UPDATE, DELETE ON interne_anmeldeplattform.* TO 'anmeldeplattform'@'localhost';
FLUSH PRIVILEGES;
```

### 5. Anwendung konfigurieren

Die Zugangsdaten stehen in einer lokalen Konfigurationsdatei, die nicht ins Repository gehört:

1. `config.example.php` nach `config.php` kopieren.
2. Unter `base_url` den Pfad der Anwendung im Browser eingeben, ohne http://localhost
3. Host (`localhost`), Datenbankname (`interne_anmeldeplattform`), Benutzer (den Benutzer aus Schritt 4, lokal auch `root`) und Passwort (lokal meist leer) eintragen.
4. Für den E-Mail-Versand die Felder `mail_host`, `mail_username`, `mail_password`, `mail_from`, `mail_port` und `mail_encryption` ausfüllen. Was in jedes Feld gehört, steht als Kommentar in `config.example.php`. Das endgültige Mailkonto ist noch nicht festgelegt, zum Testen das eigene Konto eintragen.

5. Prüfen, ob der Versand funktioniert. Vorher muss `composer install` ausgeführt worden sein (siehe Abschnitt [Bibliotheken (Composer)](#5-bibliotheken-composer)). Im Projektordner:

   Für Windows:
   ```
   C:\xampp\php\php.exe scripts/test_email.php name@example.org
   ```
   Für macOS:
   ```
   /Applications/XAMPP/xamppfiles/bin/php scripts/test_email.php name@example.org
   ```
   `name@example.org` durch die eigene Adresse ersetzen. Bei `Test-E-Mail erfolgreich gesendet.` hat der Mailserver die Mail angenommen. Danach prüfen, ob sie angekommen ist (ggf. im Spam-Ordner).

`config.php` steht in der `.gitignore`. Zugangsdaten dürfen nie committet werden.

### 6. Koordinatoren-Accounts anlegen

Für jeden Koordinator einmal das Skript `scripts/koordinator-anlegen.php` ausführen. Dafür muss die Datenbank laufen (bei XAMPP „MySQL" gestartet) und `config.php` eingerichtet sein (Schritt 5). Lokal nur fiktive Namen und E-Mail-Adressen verwenden.

Den Projektordner im Terminal öffnen: in GitHub Desktop **Repository → Open in Command Prompt** (macOS: **Open in Terminal**). Dann:

Für Windows:
```
C:\xampp\php\php.exe scripts/koordinator-anlegen.php "Vorname Nachname" name@example.org
```
Für macOS:
```
/Applications/XAMPP/xamppfiles/bin/php scripts/koordinator-anlegen.php "Vorname Nachname" name@example.org
```

Das Skript erzeugt ein zufälliges Passwort und zeigt es einmal an. In der Datenbank steht nur der Hash, deshalb lässt sich das Passwort später nicht mehr anzeigen. Danach kann sich der Koordinator auf der Startseite der Anwendung anmelden und landet auf der Startseite für Koordinatoren.

Existiert die E-Mail-Adresse schon, wird kein Account angelegt und eine Fehlermeldung erscheint.

### Datenbank zurücksetzen

Das Skript legt nur Tabellen an und löscht nichts. Ein zweites Einspielen in dieselbe Datenbank bricht deshalb mit der Meldung ab, dass die Tabellen bereits existieren. Zum Zurücksetzen die Datenbank löschen und ab Schritt 1 neu anlegen:

```sql
DROP DATABASE interne_anmeldeplattform;
```

Dabei gehen alle Daten verloren. Für Entwicklung und Tests werden ausschließlich fiktive Daten verwendet.

## 5. Bibliotheken (Composer)

Composer installiert die PHP-Bibliotheken, die das Projekt braucht.

- `composer.json`: Liste aller Bibliotheken des Projekts.
- `composer.lock`: die genauen Versionen, die installiert werden. Dadurch haben alle Rechner, GitHub Actions und die Instituts-VM dieselben Versionen.
- `vendor/`: Ordner, in den die Bibliotheken installiert werden. Er wird nicht ins Repository hochgeladen (steht in `.gitignore`), weil ihn jeder mit `composer install` selbst erzeugen kann.

Alle Befehle werden im Projektordner ausgeführt: in GitHub Desktop **Repository → Open in Command Prompt** (macOS: **Open in Terminal**).

### Composer installieren (einmalig)

1. Installer von https://getcomposer.org/download/ herunterladen und ausführen.
2. Falls der Installer nach PHP fragt: `C:\xampp\php\php.exe` (macOS: `/Applications/XAMPP/xamppfiles/bin/php`).
3. Prüfen: `composer --version` zeigt eine Versionsnummer.

### Bibliotheken installieren

`composer install`

Nötig nach dem ersten Klonen und nach jedem Pull, bei dem sich `composer.json` oder `composer.lock` geändert hat. Ohne diesen Schritt funktionieren lokal weder die Tests noch Teile der Anwendung, die Bibliotheken verwenden.

### Neue Bibliothek hinzufügen

1. In der eigenen Branch arbeiten (siehe Abschnitt 3).
2. `composer require name/paket`, z. B. `composer require phpmailer/phpmailer`
   Bibliotheken, die nur für Tests gebraucht werden: `composer require --dev name/paket`
3. `composer.json` und `composer.lock` committen und pushen, danach wie gewohnt Pull Request.

`composer.json` nicht von Hand bearbeiten, sonst passt `composer.lock` nicht mehr dazu und die Bibliothek wird nicht installiert.

### Bibliotheken aktualisieren

1. In einer eigenen Branch `composer update` ausführen. Das installiert die neuesten Versionen, die `composer.json` erlaubt, und aktualisiert `composer.lock`.
2. `composer.lock` committen, pushen und Pull Request erstellen. Die automatisierten Tests zeigen, ob mit den neuen Versionen noch alles funktioniert.
## 6. Automatisierte Tests

Die Tests liegen im Ordner `tests/`. Sie laufen bei jedem Push und jedem Pull Request automatisch über GitHub Actions. Das Ergebnis (✓ oder ✗) steht im Pull Request und im Tab **Actions**. Dort sieht man bei einem Fehler auch, welcher Test fehlgeschlagen ist und mit welcher Meldung.

### Neuen Test schreiben

Es gibt zwei Arten von Tests:

- **Tests mit Datenbank** (die meisten): erben von `DatenbankTestCase`. Beispiel: `tests/DatenbankBeispielTest.php`.
- **Tests ohne Datenbank**, z. B. für reine Berechnungen: erben direkt von `TestCase`. Beispiel: `tests/BeispielTest.php`.

`tests/BeispielTest.php` erklärt in den Kommentaren am besten, wie ein Test grundsätzlich aufgebaut ist. Deshalb zuerst dort nachlesen, auch wenn man einen Datenbanktest schreibt.

So legt man einen neuen Datenbanktest an:

1. Neue Datei in `tests/` anlegen, z. B. `tests/StichtagTest.php`. Dateiname und Klassenname müssen gleich sein und auf `Test` enden, sonst findet PHPUnit den Test nicht.
2. `DatenbankTestCase.php` einbinden und davon erben:

   ```php
   <?php

   require_once __DIR__ . '/DatenbankTestCase.php';

   class StichtagTest extends DatenbankTestCase
   {
       public function testStichtagWirdGespeichert(): void
       {
           // Über $this->pdo auf die Testdatenbank zugreifen.
       }
   }
   ```

3. Jede `public function`, deren Name mit `test` beginnt, wird automatisch ausgeführt.
4. Test zusammen mit dem Code, den er prüft, in derselben Branch committen und pushen.

Wichtig für Datenbanktests:

- Vor **jedem einzelnen Test** (ein Test entspricht einer Funktion) werden alle Tabellen gelöscht und anhand von `database/database.sql` neu angelegt. Jeder Test startet also mit einer leeren Datenbank.
- Daten, die ein Test braucht, muss er deshalb selbst einfügen. Ein Test darf sich nicht auf Daten aus einem anderen Test verlassen.
- Wird `database/database.sql` geändert, verwenden die Tests automatisch das neue Schema.

### Automatische Ausführung mit GitHub Actions

Die Datei `.github/workflows/automatisierte-tests.yml` legt fest, was GitHub bei jedem Push und Pull Request ausführt. Dort sieht man genau, welche PHP- und MariaDB-Version installiert werden, wie die Testdatenbank eingerichtet wird und mit welchem Befehl die Tests gestartet werden.

Für die Tests startet GitHub eine eigene MariaDB-Datenbank. Sie hat nichts mit der lokalen Datenbank oder der Datenbank auf der VM zu tun.

Die Workflow-Datei betrifft die Tests aller Teammitglieder, deshalb nur nach Absprache ändern.

### Tests lokal ausführen (optional)

Nicht nötig, weil die Tests ohnehin bei jedem Push laufen. Lokal sieht man das Ergebnis aber sofort, ohne pushen und auf GitHub warten zu müssen.

**1. Composer einrichten**

Composer installieren und `composer install` ausführen (siehe Abschnitt [Bibliotheken (Composer)](#5-bibliotheken-composer)). Damit wird PHPUnit in den Ordner `vendor/` installiert.

**2. Testdatenbank anlegen (einmalig)**

Die Tests brauchen eine eigene, leere Datenbank namens `interne_anmeldeplattform_test`. Auf keinen Fall die Entwicklungsdatenbank verwenden: Vor jedem Test werden alle Tabellen gelöscht. Deshalb akzeptiert `DatenbankTestCase` nur Datenbanknamen, die auf `test` enden.

Anlegen z. B. über phpMyAdmin oder mit:

```sql
CREATE DATABASE interne_anmeldeplattform_test
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Die Tabellen müssen nicht manuell angelegt werden, das passiert automatisch vor jedem Test.

**3. Tests ausführen**

MySQL/MariaDB in XAMPP muss laufen. Dann im Hauptverzeichnis des Projekts:

- Windows: `vendor\bin\phpunit tests`
- macOS: `vendor/bin/phpunit tests`

**Zugangsdaten**

Ohne weitere Einstellungen verwenden die Tests die XAMPP-Standardwerte:

- Host: `127.0.0.1`
- Port: `3306`
- Datenbank: `interne_anmeldeplattform_test`
- Benutzer: `root`
- Passwort: leer

Wer lokal andere Zugangsdaten hat, kann sie über die Umgebungsvariablen `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_NAME`, `TEST_DB_USER` und `TEST_DB_PASSWORD` setzen, z. B.:

- Windows (PowerShell): `$env:TEST_DB_PASSWORD="meinPasswort"; vendor\bin\phpunit tests`
- macOS: `TEST_DB_PASSWORD=meinPasswort vendor/bin/phpunit tests`

Die Zugangsdaten so nur im Terminal setzen und nicht in eine Datei im Repository schreiben.

## 7. Tägliche Ausführung auf dem Server

Auf dem Server startet cron die Datei `backend/cron/taeglich.php` einmal täglich automatisch. Wie man das einrichtet und prüft, steht in [docs/deployment.md](docs/deployment.md) im Abschnitt [„Tägliche Ausführung (Cron-Job)“](docs/deployment.md#tägliche-ausführung-cron-job). Lokal (XAMPP) ist dafür nichts einzurichten.
