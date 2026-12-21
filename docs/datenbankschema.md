# Datenmodell der internen Anmeldeplattform


**Inhalt**

1. [Worum es geht](#1-worum-es-geht)
2. [Das Diagramm](#2-das-diagramm)
3. [Die Tabellen auf einen Blick](#3-die-tabellen-auf-einen-blick)
4. [Wie die Tabellen zusammenhaengen](#4-wie-die-tabellen-zusammenhaengen)
5. [Jede Tabelle im Detail](#5-jede-tabelle-im-detail)
6. [Lebenslauf eines Semesters](#6-lebenslauf-eines-semesters)
7. [Loeschen und Aufbewahrung](#7-loeschen-und-aufbewahrung)
8. [Welche Regel wo geprueft wird](#8-welche-regel-wo-geprueft-wird)
9. [Abgeleitete Daten: was bewusst nicht gespeichert wird](#9-abgeleitete-daten-was-bewusst-nicht-gespeichert-wird)
10. [Beispiel: ein Semester mit Daten](#10-beispiel-ein-semester-mit-daten)
11. [Datenschutz](#11-datenschutz)
12. [Schema aendern](#12-schema-aendern)

---

## 1. Worum es geht

Die Plattform sammelt je Semester, **welche Betreuer:innen (Name, E-Mail) eine Arbeitsgruppe (AG) im Praktikum stellt**. Dafuer braucht sie vier Arten von Daten:

| Datenart | Frage, die sie beantwortet | Tabellen |
|---|---|---|
| **Stammdaten** | Welche AGs gibt es, wer darf sich anmelden? | `ag`, `benutzer` |
| **Meldungen** | Wer betreut in welchem Semester fuer welche AG? | `betreuer`, `abwesenheit`, `ag_angabe_je_semester` |
| **Ablaufsteuerung** | Wann gelten welche Fristen und wann gehen welche Mails raus? | `semester`, `standardeinstellungen` |
| **Protokolle** | Was wurde schon verschickt? Laeuft der taegliche Job noch? | `mail_protokoll`, `cron_status` |

Die zwei Rollen im System:

* **AGL** (AG-Leitung): sieht und bearbeitet nur die Meldung der **eigenen** AG, und nur im offenen Meldezeitraum.
* **Koordinator**: sieht alle AGs, kann alles nachtragen, Semester und Einstellungen verwalten. Ein Koordinator gehoert **keiner** AG an.

---

## 2. Das Diagramm

Das Diagramm zeigt alle neun Tabellen, ihre wichtigsten Spalten und die Beziehungen. GitHub stellt Mermaid-Diagramme direkt im Browser dar.

```mermaid
erDiagram
    ag |o--o| benutzer : "hat hoechstens eine AGL"
    ag ||--o{ betreuer : "stellt"
    semester ||--o{ betreuer : "enthaelt"
    betreuer ||--o{ abwesenheit : "hat"
    ag ||--o{ ag_angabe_je_semester : "macht Angaben"
    semester ||--o{ ag_angabe_je_semester : "gilt fuer"
    benutzer |o--o{ betreuer : "hat eingetragen"
    semester |o--o{ mail_protokoll : "gehoert zu"
    benutzer |o--o{ mail_protokoll : "Empfaenger"
    ag |o--o{ mail_protokoll : "betrifft"

    ag {
        int ag_id PK
        varchar name UK
        datetime angelegt_am
    }
    benutzer {
        int benutzer_id PK
        varchar name
        varchar email UK
        enum rolle "AGL oder Koordinator"
        int ag_id FK "UK, NULL bei Koordinator"
        varchar passwort_hash "NULL bis Zugangsdaten gesendet"
        enum zugangsdaten_status
        datetime zugangsdaten_gesendet_am
        datetime letzte_passwort_anforderung_am
    }
    semester {
        int semester_id PK
        enum semesterart "SoSe oder WiSe"
        smallint jahr "UK mit semesterart"
        date semesterbeginn_datum
        enum status "importiert, aktiv, abgeschlossen"
        date anlege_datum
        date aufforderung_datum
        date meldefrist_datum
        smallint erinnerung_abstand_tage
        tinyint max_aufforderung_und_erinnerungen
        smallint mindestanzahl_betreuer_gp
        tinyint mail_schalter "5 Ja/Nein-Schalter"
    }
    betreuer {
        int betreuer_id PK
        int semester_id FK
        int ag_id FK
        varchar name
        varchar email "UK mit semester_id"
        enum praktikum_art "GP, FP oder leer"
        int eingetragen_von_benutzer_id FK
    }
    abwesenheit {
        int abwesenheit_id PK
        int betreuer_id FK
        date von_datum
        date bis_datum
    }
    ag_angabe_je_semester {
        int ag_id PK, FK
        int semester_id PK, FK
        tinyint stellt_keine_betreuer
        datetime geaendert_am
    }
    mail_protokoll {
        bigint mail_protokoll_id PK
        enum mail_art
        enum ausloeser "automatisch oder manuell"
        tinyint laufende_nummer
        int semester_id FK
        int ag_id FK
        int empfaenger_benutzer_id FK
        varchar empfaenger_email
        enum status "gesendet oder fehlgeschlagen"
        varchar fehlermeldung
        varchar eindeutigkeits_schluessel UK
        datetime versendet_am
    }
    standardeinstellungen {
        tinyint einstellungen_id PK "immer 1"
        char anlege_und_beginn_tage "SoSe und WiSe"
        smallint fristen_in_tagen "Aufforderung, Meldefrist, Abstand"
        tinyint mail_schalter "5 Ja/Nein-Schalter"
    }
    cron_status {
        tinyint cron_status_id PK "immer 1"
        datetime letzter_start_am
        datetime letzter_erfolgreicher_abschluss_am
        date letzter_lauf_fuer_datum
        varchar letzte_fehlermeldung
    }
```

**So liest man das Diagramm**

| Zeichen | Bedeutung |
|---|---|
| `PK` | Primaerschluessel: identifiziert eine Zeile eindeutig |
| `FK` | Fremdschluessel: verweist auf eine Zeile einer anderen Tabelle |
| `UK` | eindeutig (`UNIQUE`): derselbe Wert darf nicht zweimal vorkommen |
| `\|\|` | genau eins |
| `o\|` | null oder eins |
| `o{` | null, eins oder viele |

Beispiel: `ag ||--o{ betreuer` heisst: *Jede Betreuungsperson gehoert zu genau einer AG; eine AG kann beliebig viele Betreuungspersonen haben (auch keine).*

In `semester` und `standardeinstellungen` fasst das Diagramm gleichartige Spalten zusammen (`mail_schalter`, `fristen_in_tagen`, `anlege_und_beginn_tage` sind **keine echten Spaltennamen**); die genauen Spalten stehen in Abschnitt 5.

`standardeinstellungen` und `cron_status` haben **keine Verbindung** zu den anderen Tabellen. Sie sind einzeilige Hilfstabellen.

### Die Kurzform

```text
ag ----(0..1)---- benutzer                      eine AG hat hoechstens eine AGL
ag ----(1..n)---- betreuer ----(n..1)---- semester
betreuer ----(1..n)---- abwesenheit
ag, semester ----(n..m)---- ag_angabe_je_semester
semester, benutzer, ag ----(0..n)---- mail_protokoll
standardeinstellungen (1 Zeile)      cron_status (1 Zeile)
```

---

## 3. Die Tabellen auf einen Blick

| Tabelle | Was steht drin? | Eine Zeile entspricht | Typische Zeilenzahl | Wer aendert sie? |
|---|---|---|---|---|
| `ag` | die Arbeitsgruppen | einer AG | einige Dutzend | Koordinator (AG-Verwaltung, CSV-Import) |
| `benutzer` | Benutzer mit Anmeldung | einer Person mit Login (AGL oder Koordinator) | je AG eine AGL, wenige Koordinatoren | Koordinator, Installation, "Passwort vergessen" |
| `semester` | ein Semester mit Terminen und Schaltern | einem Semester | wenige (nur die letzten 4) | Cron-Job (anlegen, Status), Koordinator (Termine, Nachtragen) |
| `standardeinstellungen` | Vorlage fuer neue Semester | **genau einer** Zeile | 1 | Koordinator (Seite E-Mails/Einstellungen) |
| `betreuer` | gemeldete Betreuer:innen | einer Person **in einem Semester** | je Semester einige Hundert | AGL (eigene AG), Koordinator (alle) |
| `abwesenheit` | Abwesenheitszeitraeume | einem Zeitraum einer Person | wenige | AGL, Koordinator |
| `ag_angabe_je_semester` | "Wir stellen keine Betreuer:innen" | einer AG in einem Semester | hoechstens AGs x Semester | AGL, Koordinator |
| `mail_protokoll` | jede versendete oder fehlgeschlagene Mail | einem Versandversuch | waechst je Semester | nur das System |
| `cron_status` | Lebenszeichen des taeglichen Jobs | **genau einer** Zeile | 1 | nur `cron/taeglich.php` |

---

## 4. Wie die Tabellen zusammenhaengen

Jede Beziehung ist ein Fremdschluessel. Die Spalte *Loeschen* sagt, was passiert, wenn die **referenzierte** Zeile geloescht wird (Erklaerung der Begriffe in Abschnitt 7).

| Von (Kindtabelle.Spalte) | Nach (Elterntabelle.Spalte) | Bedeutung | Pflicht? | Loeschen der Eltern-Zeile |
|---|---|---|---|---|
| `benutzer.ag_id` | `ag.ag_id` | Die AGL gehoert zu dieser AG. `UNIQUE`: hoechstens eine AGL je AG. | optional (Koordinator: immer leer) | **blockiert** (`RESTRICT`) |
| `betreuer.semester_id` | `semester.semester_id` | In diesem Semester wurde die Person gemeldet. | ja | Betreuer:innen werden **mitgeloescht** |
| `betreuer.ag_id` | `ag.ag_id` | Fuer diese AG wurde die Person gemeldet. | ja | **blockiert** |
| `betreuer.eingetragen_von_benutzer_id` | `benutzer.benutzer_id` | Wer hat eingetragen? (nur zur Nachvollziehbarkeit) | optional | Feld wird **leer** (`SET NULL`) |
| `abwesenheit.betreuer_id` | `betreuer.betreuer_id` | Die Abwesenheit gehoert zu dieser Person. | ja | Abwesenheiten werden **mitgeloescht** |
| `ag_angabe_je_semester.ag_id` | `ag.ag_id` | Angabe der AG ... | ja (Teil des Schluessels) | Angabe wird **mitgeloescht** |
| `ag_angabe_je_semester.semester_id` | `semester.semester_id` | ... fuer dieses Semester. | ja (Teil des Schluessels) | Angabe wird **mitgeloescht** |
| `mail_protokoll.semester_id` | `semester.semester_id` | Die Mail gehoerte zu diesem Semester. | optional | Protokolleintraege werden **mitgeloescht** |
| `mail_protokoll.ag_id` | `ag.ag_id` | Die Mail betraf diese AG. | optional | Feld wird **leer** |
| `mail_protokoll.empfaenger_benutzer_id` | `benutzer.benutzer_id` | Die Mail ging an diesen Benutzer. | optional | Protokolleintraege werden **mitgeloescht** |

### Zwei Beziehungen, die oft verwechselt werden

**`betreuer` ist nicht `benutzer`.** Ein Benutzer ist jemand, der sich **einloggt** (AGL, Koordinator). Ein Eintrag in `betreuer` ist jemand, der **gemeldet wird**, und der muss kein Benutzer sein und ist es in aller Regel nicht. Die einzige Verbindung ist `eingetragen_von_benutzer_id`: *wer hat die Person eingetragen*.

**`betreuer` ist je Semester eine eigene Zeile.** Dieselbe Person in zwei Semestern sind zwei Zeilen. Das macht das Loeschen einfach: Wird ein Semester geloescht, ist alles weg, was daran hing, ohne dass man Personen einzeln zusammensuchen muss.

---

## 5. Jede Tabelle im Detail

### 5.1 `ag` : die Arbeitsgruppen

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `ag_id` | INT, auto | ja | Schluessel. **Aendert sich nie.** |
| `name` | VARCHAR(150) | ja | Name der AG, eindeutig (`uq_ag_name`) |
| `angelegt_am` | DATETIME | ja | Standard: jetzt |

**Verwendung:** AG-Verwaltung (`koordinator/ags.php`), CSV-Import der AGL (`agl_import.php`), Auswahl der AG bei der Meldung. Eine AG ist nur dann loeschbar, wenn **niemand** sie noch referenziert (keine AGL, keine Betreuer:innen). Sonst verweigert die Datenbank das Loeschen.

### 5.2 `benutzer` : Benutzer mit Anmeldung

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `benutzer_id` | INT, auto | ja | Schluessel |
| `name` | VARCHAR(150) | ja | Anzeigename |
| `email` | VARCHAR(254) | ja | Login-Name und Mailadresse, eindeutig |
| `rolle` | ENUM('AGL','Koordinator') | ja | steuert die Rechte |
| `ag_id` | INT | nein | die AG der AGL; bei Koordinatoren **immer leer** |
| `passwort_hash` | VARCHAR(255) | nein | nur der Hash (`password_hash`); leer = noch kein Passwort, Login nicht moeglich |
| `zugangsdaten_status` | ENUM | ja | `nicht_gesendet`, `gesendet`, `zustellung_fehlgeschlagen` |
| `zugangsdaten_gesendet_am` | DATETIME | nein | Zeitpunkt des Versands |
| `letzte_passwort_anforderung_am` | DATETIME | nein | Sperre: "Passwort vergessen" nur 1x pro Stunde |
| `angelegt_am` | DATETIME | ja | Standard: jetzt |

**Regeln in der Datenbank**

* `email` ist eindeutig, `ag_id` ist eindeutig: **eine AG hat hoechstens eine AGL**. Mehrere Benutzer ohne AG sind trotzdem moeglich, denn `NULL` zaehlt bei `UNIQUE` nicht als gleicher Wert.
* `chk_benutzer_rolle_ag`: `rolle = 'AGL' OR ag_id IS NULL`. Ein **Koordinator hat nie eine AG**. Eine AGL ohne AG ist erlaubt, solange sie noch nicht zugeordnet ist.

**Verwendung:** Login (`index.php`, `backend/auth.php`), Rollenpruefung auf jeder Seite, Zugangsdaten senden (`zugangsdaten.php`), Mail-Empfaenger. Aus `rolle` und `ag_id` folgt, auf welche Daten jemand Zugriff hat: eine AGL nur auf `betreuer` mit **ihrer** `ag_id`.

> **Warum gibt es bei `fk_benutzer_ag` kein `ON UPDATE CASCADE`?**
> MySQL verbietet einen `CHECK` auf einer Spalte, wenn deren Fremdschluessel eine Aktion `CASCADE`, `SET NULL` oder `SET DEFAULT` hat (Fehler 3823). Wir wollen aber den `CHECK` `chk_benutzer_rolle_ag`. Die Aktion `ON UPDATE CASCADE` ist entbehrlich, weil sich eine `ag_id` nie aendert (der Code ruft nur `UPDATE ag SET name = ...` auf). Ohne die Aktion gilt standardmaessig `RESTRICT`/`NO ACTION`, und der `CHECK` ist erlaubt. Das wurde auf MySQL 8.0 und MariaDB getestet.

### 5.3 `semester` : ein Semester mit seinen Terminen

| Spalte | Typ | Bedeutung |
|---|---|---|
| `semester_id` | INT, auto | Schluessel |
| `semesterart` | ENUM('SoSe','WiSe') | Sommer- oder Wintersemester |
| `jahr` | SMALLINT | Kalenderjahr, in dem das Semester **beginnt** (WiSe 2026/27 hat `jahr = 2026`) |
| `semesterbeginn_datum` | DATE | offizieller Beginn: 1.4. bzw. 1.10. |
| `status` | ENUM | `importiert`, `aktiv`, `abgeschlossen` (siehe Abschnitt 6) |
| `anlege_datum` | DATE | "Tag 0": Tag, an dem das Semester angelegt wurde (1.2. bzw. 1.8.); bei `importiert` leer |
| `aufforderung_datum` | DATE | Beginn des Meldezeitraums, erste Mail; bei `importiert` leer |
| `meldefrist_datum` | DATE | letzter Tag, an dem AGL noch aendern duerfen; bei `importiert` leer |
| `erinnerung_abstand_tage` | SMALLINT | Abstand zwischen Mails, Standard 14 |
| `max_aufforderung_und_erinnerungen` | TINYINT | Aufforderung zaehlt als erste Mail: 3 = Aufforderung + 2 Erinnerungen |
| `ehemalige_betreuer_anschreiben_nach_tagen` | SMALLINT | Tage nach der letzten Erinnerung, Standard 14 |
| `mindestanzahl_betreuer_gp` | SMALLINT | Warnschwelle fuer GP-Betreuer:innen, Standard 10 |
| `mail_aufforderung_aktiv` ... `mail_gp_warnung_aktiv` | TINYINT(1) | fuenf Schalter: welche automatischen Mails dieses Semester laufen |
| `angelegt_am` | DATETIME | Standard: jetzt |

**Regeln in der Datenbank**

* `(semesterart, jahr)` ist eindeutig: kein Semester doppelt.
* `meldefrist_datum >= aufforderung_datum` (`chk_semester_termine`).
* Ein Semester, das nicht `importiert` ist, **muss** `anlege_datum`, `aufforderung_datum` und `meldefrist_datum` haben (`chk_semester_aktiv_hat_termine`).
* Abstand und Hoechstzahl der Mails sind mindestens 1.

**Wichtig:** Alle Fristen stehen **am Semester**, nicht nur in den Einstellungen. Beim Anlegen werden die Werte aus `standardeinstellungen` **kopiert**. Wer spaeter die Standardwerte aendert, aendert damit kein laufendes Semester.

### 5.4 `standardeinstellungen` : Vorlage fuer neue Semester

**Genau eine Zeile** (`einstellungen_id = 1`, per `CHECK` erzwungen). Sie wird bei der Installation angelegt.

| Gruppe | Spalten | Standardwerte |
|---|---|---|
| Kalender | `sommersemester_anlege_tag`, `sommersemester_beginn_tag`, `wintersemester_anlege_tag`, `wintersemester_beginn_tag` | `02-01`, `04-01`, `08-01`, `10-01` (Format `MM-TT`, ohne Jahr) |
| Fristen (Tage ab dem Anlegetag) | `aufforderung_nach_tagen`, `meldefrist_nach_tagen` | 14, 49 |
| Rhythmus | `erinnerung_abstand_tage`, `max_aufforderung_und_erinnerungen`, `ehemalige_betreuer_anschreiben_nach_tagen`, `mindestanzahl_betreuer_gp` | 14, 3, 14, 10 |
| Schalter | `mail_aufforderung_aktiv`, `mail_erinnerung_aktiv`, `mail_koordinatoren_warnung_aktiv`, `mail_ehemalige_betreuer_aktiv`, `mail_gp_warnung_aktiv` | alle 1 (an) |

**Bewusst keine Einstellung:** die Aufbewahrungsdauer (3 Semester). Sie steht fest im Code (`AUFBEWAHRUNG_SEMESTER` in `backend/services/fristen.php`), damit niemand sie aus Versehen verlaengert.

### 5.5 `betreuer` : die gemeldeten Betreuer:innen

Das ist die **Haupttabelle** der Anwendung.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `betreuer_id` | INT, auto | ja | Schluessel |
| `semester_id` | INT | ja | in welchem Semester |
| `ag_id` | INT | ja | fuer welche AG |
| `name` | VARCHAR(150) | ja | Name der Person |
| `email` | VARCHAR(254) | ja | Mailadresse der Person |
| `praktikum_art` | ENUM('GP','FP') | nein | Art des Praktikums; leer = nicht angegeben |
| `eingetragen_von_benutzer_id` | INT | nein | Nachvollziehbarkeit; wird leer, wenn der Benutzer geloescht wird |
| `angelegt_am`, `geaendert_am` | DATETIME | ja | automatisch gepflegt |

**Regeln in der Datenbank**

* `(semester_id, email)` ist eindeutig: dieselbe Mailadresse darf **pro Semester nur einmal** vorkommen.
* Eine Person gehoert pro Semester zu **genau einer** AG. Ein AG-Wechsel ist eine Aenderung von `ag_id` (nur Koordinatoren duerfen das).
* Indizes auf `(semester_id, ag_id)` fuer die Uebersichten je AG und auf `email` fuer die Suche nach ehemaligen Betreuer:innen.

**Verwendung:** Eintragen und Bearbeiten (`agl.php`, `koordinator/meldungen.php`, Regeln in `betreuer_aktionen.php` und `validierung.php`), Export (`csv_export.php`), Mail "Ehemalige Betreuer:innen anschreiben" (Quelle: letzen zwei Semester).

### 5.6 `abwesenheit` : Abwesenheitszeitraeume (Erweiterung)

| Spalte | Typ | Bedeutung |
|---|---|---|
| `abwesenheit_id` | INT, auto | Schluessel |
| `betreuer_id` | INT | zu welcher Person |
| `von_datum`, `bis_datum` | DATE | Zeitraum, `bis_datum >= von_datum` (`CHECK`) |

Eine Person kann **mehrere** Zeitraeume haben. Die Zeilen verschwinden mit der Person und damit mit dem Semester.

### 5.7 `ag_angabe_je_semester` : "Wir stellen keine Betreuer:innen"

| Spalte | Typ | Bedeutung |
|---|---|---|
| `ag_id`, `semester_id` | INT | **zusammen** der Primaerschluessel |
| `stellt_keine_betreuer` | TINYINT(1) | 1 = die AG hat ausdruecklich gemeldet, dass sie niemanden stellt |
| `geaendert_am` | DATETIME | automatisch |

Eine Zeile entsteht **erst**, wenn es etwas anzugeben gibt. Fehlt die Zeile, gilt der Standard `stellt_keine_betreuer = 0`. Ohne diese Tabelle waere "AG hat noch nicht gemeldet" nicht von "AG hat gemeldet: stellt niemanden" zu unterscheiden.

### 5.8 `mail_protokoll` : jede Mail, die das System versucht hat

Das Protokoll hat **zwei Zwecke**: (1) **Doppelversand verhindern**, (2) **fehlgeschlagene Mails fuer Koordinatoren sichtbar machen**.

| Spalte | Typ | Bedeutung |
|---|---|---|
| `mail_protokoll_id` | BIGINT, auto | Schluessel |
| `mail_art` | ENUM | `zugangsdaten`, `semester_angelegt`, `aufforderung`, `erinnerung`, `koordinatoren_warnung_ohne_meldung`, `ehemalige_betreuer_anschreiben`, `gp_warnung` |
| `ausloeser` | ENUM | `automatisch` (Cron) oder `manuell` (Koordinator) |
| `laufende_nummer` | TINYINT | Aufforderung = 1, Erinnerungen = 2, 3, ... |
| `semester_id`, `ag_id`, `empfaenger_benutzer_id` | INT | optionale Verweise (siehe Abschnitt 4) |
| `empfaenger_email` | VARCHAR(254) | Adresse zum Zeitpunkt des Versands (bleibt auch nach Loeschen des Benutzers lesbar, solange der Eintrag besteht) |
| `status` | ENUM | `gesendet` oder `fehlgeschlagen` |
| `fehlermeldung` | VARCHAR(500) | nur bei Fehlschlag, **ohne Passwoerter** |
| `eindeutigkeits_schluessel` | VARCHAR(255) | Doppelversand-Schutz (siehe unten) |
| `versendet_am` | DATETIME | Standard: jetzt |

**Wie der Doppelversand-Schutz funktioniert.** Beim erfolgreichen Senden wird ein Schluessel gespeichert, z. B.

```text
aufforderung|<semester_id>|<email>|1
erinnerung|<semester_id>|<email>|2
warnung|<semester_id>|<email>
gp|<semester_id>|<email>
ehemalige|<semester_id>|<email>
```

`eindeutigkeits_schluessel` ist `UNIQUE`. Laeuft der Cron-Job zweimal oder parallel, scheitert das zweite Einfuegen am Schluessel und die Mail geht nicht doppelt raus. **Nur bei Erfolg** wird der Schluessel gesetzt. Bei `fehlgeschlagen` bleibt er `NULL` (mehrere `NULL` sind erlaubt), damit ein neuer Versuch nicht blockiert wird. Manuelle Erinnerungen setzen keinen Schluessel und zaehlen deshalb nicht fuer den 14-Tage-Rhythmus.

**Nie speichern:** den Mailtext. Er kann ein Klartext-Passwort enthalten (Zugangsdaten-Mail).

### 5.9 `cron_status` : Lebenszeichen des taeglichen Jobs

**Genau eine Zeile** (`cron_status_id = 1`, per `CHECK` erzwungen).

| Spalte | Bedeutung |
|---|---|
| `letzter_start_am` | wann `cron/taeglich.php` zuletzt gestartet ist |
| `letzter_erfolgreicher_abschluss_am` | wann er zuletzt **fehlerfrei** durchlief |
| `letzter_lauf_fuer_datum` | fuer welches Datum gerechnet wurde (bei simuliertem Datum abweichend) |
| `letzte_fehlermeldung` | Text des letzten Fehlers |

Die Startseite der Koordinatoren zeigt den Status **rot**, wenn der letzte erfolgreiche Abschluss laenger als 2 Tage zurueckliegt. So faellt ein vergessener oder defekter Cron-Eintrag auf.

---

## 6. Lebenslauf eines Semesters

Das Feld `semester.status` steuert, was mit einem Semester passiert.

```mermaid
stateDiagram-v2
    [*] --> aktiv : Cron legt das Semester automatisch an (1.2. / 1.8.)
    [*] --> importiert : Koordinator traegt ein vergangenes Semester nach
    aktiv --> abgeschlossen : Cron-Job am semesterbeginn_datum (1.4. / 1.10.)
    importiert --> [*] : wird nach 3 Semestern geloescht
    abgeschlossen --> [*] : wird nach 3 Semestern geloescht
```

| Status | Mails | Sperre fuer AGL | Zweck |
|---|---|---|---|
| `importiert` | keine | keine | Nachgetragenes, vergangenes Semester. Die Termin-Spalten sind leer. |
| `aktiv` | ja, nach Kalender | nach `meldefrist_datum` | Meldezeitraum laeuft, der Cron-Job betreut das Semester. |
| `abgeschlossen` | keine | -- | Nur noch Verlauf und Quelle fuer "ehemalige Betreuer:innen anschreiben". |

### Zeitlicher Ablauf eines aktiven Semesters

Tag 0 ist `anlege_datum`. Die Werte in Klammern sind die Standardwerte.

```mermaid
flowchart LR
    T0["Tag 0<br/>Semester angelegt<br/>Koordinatoren informiert"]
    T14["Tag 14<br/>aufforderung_datum<br/>Mail 1, Meldung beginnt"]
    T28["Tag 28<br/>Mail 2<br/>Erinnerung"]
    T42["Tag 42<br/>Mail 3 +<br/>Warnung an Koordinatoren"]
    T49["Tag 49<br/>meldefrist_datum<br/>danach AGL gesperrt<br/>+ GP-Warnung"]
    T56["Tag 56<br/>ehemalige Betreuer:innen<br/>anschreiben"]
    SB["semesterbeginn_datum<br/>1.4. / 1.10.<br/>Status: abgeschlossen"]
    T0 --> T14 --> T28 --> T42 --> T49 --> T56 --> SB
```

Daten: `aufforderung_datum`, `meldefrist_datum` und die Abstaende stehen in `semester`. Jede verschickte Mail steht in `mail_protokoll`. Dadurch kann der Cron-Job jeden Tag neu rechnen, was **noch fehlt**, ohne etwas doppelt zu senden.

---

## 7. Loeschen und Aufbewahrung

### Begriffe

| Aktion | Wirkung, wenn die **referenzierte** Zeile geloescht wird |
|---|---|
| `CASCADE` | abhaengige Zeilen werden **mitgeloescht** |
| `SET NULL` | der Verweis wird **leer**, die Zeile bleibt |
| `RESTRICT` / ohne Angabe | das Loeschen wird **verweigert**, solange noch Verweise existieren |

### Was beim Loeschen eines Semesters passiert

Die Aufbewahrung ist auf **drei Semester zurueck** begrenzt. Beim automatischen Anlegen eines neuen Semesters loescht das System in **derselben Transaktion** das Semester drei Semester davor. Dafuer wird nur **eine** Zeile in `semester` geloescht, den Rest erledigt die Datenbank:

```mermaid
flowchart TD
    S["DELETE FROM semester<br/>(eine Zeile)"]
    B["betreuer<br/>des Semesters"]
    A["abwesenheit<br/>dieser Personen"]
    G["ag_angabe_je_semester<br/>des Semesters"]
    M["mail_protokoll<br/>des Semesters"]
    S -- CASCADE --> B
    B -- CASCADE --> A
    S -- CASCADE --> G
    S -- CASCADE --> M
    K["benutzer und ag<br/>bleiben unberuehrt"]
    S -. nie .-> K
```

Nach dem Loeschen ist **keine** personenbezogene Betreuer:innen-Angabe des Semesters mehr vorhanden.

### Was bewusst **nicht** automatisch geloescht wird

* **Benutzer (AGL und Koordinatoren)** werden nie automatisch geloescht.
* **AGs** koennen nur von Hand geloescht werden, und nur, wenn weder eine AGL noch Betreuer:innen auf sie verweisen (`RESTRICT`).
* Wird ein **Benutzer** geloescht, bleiben die von ihm eingetragenen Betreuer:innen bestehen (`eingetragen_von_benutzer_id` wird leer), aber seine Mail-Protokolleintraege verschwinden.

---

## 8. Welche Regel wo geprueft wird

Was die **Datenbank** erzwingt, kann auch ein Programmfehler nicht verletzen. Was nur der **Code** prueft, haengt von fehlerfreiem Code ab. Deshalb liegt jede Regel, die sich ausdruecken laesst, in der Datenbank. Der Code prueft zusaetzlich, um verstaendliche Fehlermeldungen zu zeigen.

| Regel | In der Datenbank | Zusaetzlich im Code |
|---|---|---|
| AG-Name eindeutig | `UNIQUE uq_ag_name` | ja |
| E-Mail eines Benutzers eindeutig | `UNIQUE uq_benutzer_email` | ja |
| Eine AG hat hoechstens eine AGL | `UNIQUE uq_benutzer_ag` | ja |
| **Ein Koordinator hat keine AG** | **`CHECK chk_benutzer_rolle_ag`** | Koordinatoren werden vom Code immer ohne AG angelegt (Vorgabe `NULL`) |
| Rolle ist AGL oder Koordinator | `ENUM` | ja |
| Semester pro Art und Jahr einmalig | `UNIQUE uq_semester_art_jahr` | ja |
| Meldefrist nicht vor Aufforderung | `CHECK chk_semester_termine` | ja |
| Aktives Semester hat alle Termine | `CHECK chk_semester_aktiv_hat_termine` | ja |
| Gleiche E-Mail pro Semester nur einmal | `UNIQUE uq_betreuer_semester_email` | ja (Fehlermeldung "schon eingetragen") |
| GP/FP nur "GP", "FP" oder leer | `ENUM` | ja |
| Abwesenheit endet nicht vor ihrem Beginn | `CHECK chk_abwesenheit_zeitraum` | ja |
| Genau eine Zeile in `standardeinstellungen` / `cron_status` | `CHECK` auf die ID | -- |
| Mail nicht doppelt senden | `UNIQUE uq_mail_eindeutigkeit` | ja (Vorab-Abfrage) |
| AGL darf nur die **eigene** AG bearbeiten | nicht moeglich | **nur Code** (`betreuer_aktionen.php`) |
| AGL darf nur im offenen Meldezeitraum aendern | nicht moeglich | **nur Code** (`fristen.php`) |
| Jeder `mail_protokoll`-Eintrag hat Semester **oder** Benutzer | nicht moeglich | **nur Code** |
| Passwort-Anforderung hoechstens 1x pro Stunde | nicht moeglich | **nur Code** (`zugangsdaten.php`) |

**Warum die letzten Zeilen nur im Code stehen:** Sie brauchen den aktuellen Zeitpunkt, die angemeldete Person oder Spalten mit `CASCADE`/`SET NULL` (darauf verbietet MySQL einen `CHECK`, siehe Abschnitt 5.2). Fuer diese Regeln sichern die Tests (`tests/`) das Verhalten ab.

---

## 9. Abgeleitete Daten: was bewusst nicht gespeichert wird

Was sich aus vorhandenen Daten berechnen laesst, wird **nicht** zusaetzlich gespeichert. Das verhindert Widerspruechliches.

| Frage | Wird so berechnet |
|---|---|
| Hat die AG gemeldet? | Gibt es mindestens eine Zeile in `betreuer` fuer diese AG **und** dieses Semester? |
| Hat die AG gemeldet, dass sie niemanden stellt? | `ag_angabe_je_semester.stellt_keine_betreuer = 1` |
| Wie viele GP-Betreuer:innen hat ein Semester? | Zeilen in `betreuer` mit `praktikum_art = 'GP'` |
| Ist die Meldefrist abgelaufen? | Heutiges Datum gegen `semester.meldefrist_datum` |
| Welche Erinnerung ist als naechste dran? | `semester`-Termine und Abstaende gegen die erfolgreichen Zeilen in `mail_protokoll` |
| Wer ist die AGL einer AG? | `benutzer` mit dieser `ag_id` und `rolle = 'AGL'` |
| Wer war in den letzten zwei Semester Betreuer:in? | `betreuer` der zwei Vorgänger-Semestern |

Ein gespeichertes Feld "hat gemeldet" koennte veralten, sobald jemand Betreuer:innen loescht. Die Ableitung kann nie veralten.

---

## 10. Beispiel: ein Semester mit Daten

Eine AG "AG Quantenoptik" meldet zwei Personen fuer das Sommersemester 2027.

**`ag`**

| ag_id | name |
|---|---|
| 7 | AG Quantenoptik |

**`benutzer`**

| benutzer_id | name | email | rolle | ag_id |
|---|---|---|---|---|
| 1 | Dr. Koordinator | koord@institut.example | Koordinator | *(leer)* |
| 12 | Dana Leitung | dana@institut.example | AGL | 7 |

**`semester`** (Auszug)

| semester_id | semesterart | jahr | status | anlege_datum | aufforderung_datum | meldefrist_datum |
|---|---|---|---|---|---|---|
| 3 | SoSe | 2027 | aktiv | 2027-02-01 | 2027-02-15 | 2027-03-22 |

**`betreuer`**

| betreuer_id | semester_id | ag_id | name | email | praktikum_art | eingetragen_von_benutzer_id |
|---|---|---|---|---|---|---|
| 41 | 3 | 7 | Max Muster | max@institut.example | GP | 12 |
| 42 | 3 | 7 | Eva Beispiel | eva@institut.example | FP | 12 |

**`abwesenheit`**

| abwesenheit_id | betreuer_id | von_datum | bis_datum |
|---|---|---|---|
| 5 | 41 | 2027-05-10 | 2027-05-21 |

**`mail_protokoll`** (Auszug)

| mail_art | laufende_nummer | semester_id | empfaenger_email | status | eindeutigkeits_schluessel |
|---|---|---|---|---|---|
| aufforderung | 1 | 3 | dana@institut.example | gesendet | `aufforderung\|3\|dana@institut.example\|1` |
| erinnerung | 2 | 3 | dana@institut.example | fehlgeschlagen | *(leer, Neuversuch erlaubt)* |

**Was die Datenbank hier verhindert**

* Ein Koordinator mit `ag_id = 7` wird abgelehnt (`chk_benutzer_rolle_ag`).
* Ein zweiter AGL-Benutzer fuer AG 7 wird abgelehnt (`uq_benutzer_ag`).
* `max@institut.example` ein zweites Mal im Semester 3 einzutragen wird abgelehnt (`uq_betreuer_semester_email`).
* AG 7 zu loeschen wird abgelehnt, solange Dana oder die Betreuer:innen auf sie verweisen.
* Semester 3 zu loeschen entfernt dagegen Max, Eva, die Abwesenheit und die Mail-Eintraege in einem Schritt, aber nicht Dana, nicht die AG.

---

## 11. Datenschutz

* **Personenbezogene Daten** sind ausschliesslich **Name** und **E-Mail-Adresse** (in `benutzer` und `betreuer`) sowie die Abwesenheitszeitraeume.
* **Passwoerter** liegen nur als Hash (`password_hash`) in `benutzer.passwort_hash`. Das Klartext-Passwort wird nie gespeichert und nie protokolliert.
* **Mailtexte** werden nicht gespeichert, und Fehlermeldungen werden vor dem Speichern von Passwoertern bereinigt.
* **Loeschfrist:** Betreuer:innen-Daten verschwinden automatisch drei Semester nach dem Semester, zu dem sie gehoeren (Abschnitt 7).
* **Zugriff:** Der Webserver sperrt `database/`, `backend/`, `config/`, `scripts/`, `storage/` und `tests/` per `.htaccess`. Das Schema ist von aussen nicht abrufbar.

---

## 12. Schema aendern

* Das Schema wird nur fuer **neue** Installationen ausgefuehrt (`scripts/install.php` bricht bei nicht leerer Datenbank ab).
* Fuer eine **laufende** Installation entsteht eine eigene SQL-Datei mit `ALTER TABLE` in `database/migrationen/`, und [`docs/deployment.md`](deployment.md) nennt sie beim Update.
* Nach jeder Aenderung: dieses Dokument, das Diagramm in Abschnitt 2 und `datenbankschema.md` anpassen und die Tests laufen lassen.

### Aenderungshistorie

| Datum | Aenderung | Migration |
|---|---|---|
| 2026-12 | Tabelle `konto` heisst jetzt `benutzer` (Spalten und Schluessel entsprechend); neuer `CHECK chk_benutzer_rolle_ag` (Koordinator hat keine AG); `fk_benutzer_ag` ohne `ON UPDATE CASCADE`, weil MySQL sonst den `CHECK` verbietet | [`2026-12_benutzer_und_check_rolle_ag.sql`](../database/migrationen/2026-12_benutzer_und_check_rolle_ag.sql) |
