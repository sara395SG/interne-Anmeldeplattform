# Datenbankschema

Übersicht über die gespeicherten Daten der Anmeldeplattform für Betreuende im Physikalischen Praktikum und darüber, wie sie zusammenhängen. Grundlage ist das Skript [`database.sql`](../database/database.sql).

## 1. ER-Diagramm

```mermaid
erDiagram
    ag ||--o| benutzer : "hat (höchstens) eine AGL"
    ag ||--o{ betreuer : "stellt"
    semester ||--o{ betreuer : "Anmeldesemester"
    benutzer ||--o{ versendete_mail : "erhält"
    semester ||--o{ versendete_mail : "betrifft"

    ag {
        int id PK
        string name UK
    }

    semester {
        int id PK
        string bezeichnung UK
        date anmeldung_start
        date stichtag "NULL = noch nicht festgelegt"
    }

    benutzer {
        int id PK
        string name
        string email UK
        string passwort_hash
        enum rolle "AGL oder KOORDINATOR"
        int ag_id FK "UK; NULL bei Koordinatoren"
    }

    betreuer {
        int id PK
        string name
        string email
        enum praktikum "GP, FP oder NULL"
        int semester_id FK
        int ag_id FK
    }

    versendete_mail {
        int id PK
        int benutzer_id FK
        int semester_id FK
        enum typ
        datetime gesendet_am
        enum ausgeloest_von "AUTOMATISCH oder MANUELL"
    }
```

## 2. Tabellen und Felder

### 2.1 `ag` – Arbeitsgruppen

Die Arbeitsgruppen des Instituts für Kernphysik.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `id` | INT, Primärschlüssel | ja | Eindeutige Kennung |
| `name` | VARCHAR(150), eindeutig | ja | Name der AG |

**Erläuterung:** Eine AG kann nicht gelöscht werden, solange Betreuer:innen oder ein AGL auf sie verweisen. Das schützt vor versehentlichem Datenverlust.

### 2.2 `semester` – Anmeldesemester und Termine

Ein Eintrag steht für ein Semester, **für das** Betreuer:innen angemeldet werden. Das Folgesemester wird gegen Ende des laufenden Semesters angelegt.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `id` | INT, Primärschlüssel | ja | Eindeutige Kennung |
| `bezeichnung` | VARCHAR(20), eindeutig | ja | z. B. „WS 2026/27" |
| `anmeldung_start` | DATE | ja | Ab diesem Datum erhalten die AGL die Aufforderung; danach laufen die Erinnerungen |
| `stichtag` | DATE | nein | Meldefrist. Wird von den Koordinatoren festgelegt und liegt nach den Erinnerungen. `NULL` = noch nicht festgelegt |

**Erläuterung:**
- Nach dem Stichtag können AGL nichts mehr ändern. Die Prüfung erfolgt in der Anwendungslogik anhand von `stichtag`.
- Das Löschen eines Semesters löscht alle zugehörigen Meldungen (`betreuer`) und Mail-Protokolle (`versendete_mail`) mit.

### 2.3 `benutzer` – AGL und Koordinatoren

Alle Personen mit Zugang zum System. Die Rolle unterscheidet AGL von Koordinatoren.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `id` | INT, Primärschlüssel | ja | Eindeutige Kennung |
| `name` | VARCHAR(150) | ja | Name der Person |
| `email` | VARCHAR(255), eindeutig | ja | E-Mail-Adresse; gleichzeitig der Benutzername für den Login |
| `passwort_hash` | VARCHAR(255) | ja | Gehashtes Passwort (nie im Klartext gespeichert) |
| `rolle` | ENUM('AGL','KOORDINATOR') | ja | Rolle im System |
| `ag_id` | Fremdschlüssel → `ag`, eindeutig | nur AGL | AG der AGL; bei Koordinatoren `NULL` |

**Erläuterung:**
- **Regel (CHECK-Constraint):** AGL haben immer eine AG, Koordinatoren nie.
- **Eine AGL pro AG:** `ag_id` ist eindeutig. Bei einem Wechsel muss der alte Eintrag zuerst gelöscht werden.
- **Passwort:** Das Klartext-Passwort wird nur beim Erzeugen in der Aufforderungsmail versendet.
- **Löschung:** AGL werden erst durch manuelles Löschen eines Koordinators entfernt. Ihre Betreuer:innen bleiben erhalten, weil `betreuer` auf `ag` verweist und nicht auf `benutzer`.
- **E-Mail-Vergleich:** Groß- und Kleinschreibung wird nicht unterschieden. Der Login funktioniert daher unabhängig davon, wie die Adresse getippt wird.

### 2.4 `betreuer` – Meldungen

Betreuer:innen, die für ein Semester gemeldet wurden. Die Personen haben keinen Zugang zum System.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `id` | INT, Primärschlüssel | ja | Eindeutige Kennung |
| `name` | VARCHAR(150) | ja | Name der Betreuungsperson |
| `email` | VARCHAR(255) | ja | E-Mail-Adresse der Betreuungsperson |
| `praktikum` | ENUM('GP','FP') | nein | Präferenz der AGL für Grund- oder Fortgeschrittenenpraktikum. Die Koordinatoren treffen die endgültige Entscheidung und können den Wert ändern |
| `semester_id` | Fremdschlüssel → `semester` | ja | Anmeldesemester |
| `ag_id` | Fremdschlüssel → `ag` | ja | AG der Betreuungsperson |

**Erläuterung:**
- **Genau eine AG:** Jede Betreuungsperson gehört durch `ag_id` (Pflichtfeld) zu genau einer AG.
- **Mehrere Semester:** Dieselbe Person kann in mehreren Semestern auftauchen, jeweils mit eigenem Eintrag. Eine Eindeutigkeit auf die E-Mail-Adresse gibt es bewusst nicht.
- **Sichtbarkeit:** AGL sehen und bearbeiten nur Einträge ihrer eigenen AG (über `ag_id`). Koordinatoren sehen alle Einträge.
- **Automatische Löschung:** Die Daten werden nach drei Semestern gelöscht (siehe Abschnitt 4).
- **Ehemalige Betreuer:innen:** Die Anfrage nach der dritten Erinnerung geht an Personen der AG aus den letzten beiden Semestern. Der Index `idx_betreuer_ag_semester` unterstützt diese Abfrage.

### 2.5 `versendete_mail` – Protokoll versendeter E-Mails

Hält fest, wer wann welche Mail im Rahmen der Anmeldung erhalten hat. Der tägliche Cron-Job entscheidet damit, was als Nächstes zu versenden ist.

| Spalte | Typ | Pflicht | Bedeutung |
|---|---|---|---|
| `id` | INT, Primärschlüssel | ja | Eindeutige Kennung |
| `benutzer_id` | Fremdschlüssel → `benutzer` | ja | Betroffene AGL |
| `semester_id` | Fremdschlüssel → `semester` | ja | Anmeldesemester |
| `typ` | ENUM (siehe unten) | ja | Art der Mail |
| `gesendet_am` | DATETIME | ja | Zeitpunkt des Versands (Standard: aktueller Zeitpunkt) |
| `ausgeloest_von` | ENUM('AUTOMATISCH','MANUELL') | ja | Cron-Job oder manuell durch einen Koordinator |

**Mailtypen:**

| `typ` | Bedeutung |
|---|---|
| `AUFFORDERUNG` | Erste Mail mit Zugangsdaten zu Beginn der Anmeldung |
| `ERINNERUNG_1`, `ERINNERUNG_2`, `ERINNERUNG_3` | Automatische Erinnerungen im Abstand von 14 Tagen. Mit der dritten werden zusätzlich die Koordinatoren benachrichtigt |
| `EHEMALIGE_ANFRAGE` | 14 Tage nach der dritten Erinnerung: Bitte an ehemalige Betreuer:innen der AG, sich bei Interesse bei Dr. Birkhan zu melden |
| `ERINNERUNG_MANUELL` | Von einem Koordinator manuell ausgelöste Erinnerung; zählt nicht in die automatische Abfolge |

**Erläuterung:** Es gibt keinen UNIQUE-Key auf `(benutzer_id, semester_id, typ)`, damit Koordinatoren Erinnerungen auch mehrfach manuell auslösen können. Doppelte automatische Mails verhindert die Abfragelogik des Cron-Jobs (siehe Abschnitt 3).

## 3. Logik: Keine Erinnerungen für AGL mit Meldung

Es gibt dafür kein Statusfeld. Der Cron-Job prüft vor jedem Versand direkt in der Datenbank, ob für die AG im Anmeldesemester schon ein Eintrag in `betreuer` existiert:

```sql
SELECT b.id, b.email, b.ag_id
FROM benutzer b
WHERE b.rolle = 'AGL'
  AND NOT EXISTS (
        SELECT 1 FROM betreuer t
        WHERE t.ag_id = b.ag_id AND t.semester_id = :anmeldesemester
  );
```

Für die verbleibenden AGL wird in `versendete_mail` nachgesehen, welche Stufe zuletzt versendet wurde und wann. Frühestens 14 Tage danach folgt die nächste. Das Anmeldesemester ist das Semester mit `anmeldung_start <= heute` und `stichtag >= heute`.

## 4. Datenschutz und Löschung

- Gespeichert werden ausschließlich Name und E-Mail-Adresse. Bei Benutzern kommt zusätzlich der Passwort-Hash als Zugangsdatum hinzu.
- **Betreuer:innen:** Löschung automatisch nach drei Semestern.
- **AGL und Koordinatoren:** Löschung nur manuell durch einen Koordinator.
- Für Entwicklung und Tests werden ausschließlich fiktive Daten verwendet.

## 5. Abweichungen von der User Story und Entscheidungen

| Thema | Entscheidung |
|---|---|
| Namen | Ein Feld `name` statt Vorname und Nachname |
| AGL und Koordinatoren | Eine gemeinsame Tabelle `benutzer`, unterschieden durch `rolle` |
| Termine | In `semester`: `anmeldung_start` (statt „Semesterende") und `stichtag` |
| GP oder FP | Optionale Präferenz der AGL; Koordinatoren entscheiden und können sie ändern |
| Mail-Protokoll | Tabelle `versendete_mail` für „versendete Erinnerungen" |

## 6. Technische Anforderungen

- **Datenbank:** MySQL ab 8.0.16 oder MariaDB ab 10.2.1. Auf älteren Versionen wird der CHECK-Constraint der Tabelle `benutzer` nicht durchgesetzt und die Anwendung müsste die Regel selbst prüfen. Vor MySQL 5.7.9 bzw. MariaDB 10.2 lässt sich das Schema nicht anlegen.
- **Zeichensatz:** `utf8mb4` mit der Collation `utf8mb4_unicode_ci` (Groß- und Kleinschreibung sowie Akzente werden bei Vergleichen ignoriert). Die Datenbankverbindung der Anwendung muss ebenfalls auf `utf8mb4` eingestellt sein, z. B. mit `charset=utf8mb4` im PDO-DSN.

## 7. Offene Punkte

- Löschung der Betreuer:innen nach drei Semestern: Beim Löschen eines Semesters verschwinden auch dessen Termine (`anmeldung_start`, `stichtag`). Ist das gewollt, oder soll die Löschung getrennt davon erfolgen?
- Reicht eine AGL pro AG, auch bei Vertretung oder Wechsel?

## 8. Mögliche Erweiterungen (nicht Teil der Mindestanforderungen)

- Checkbox „stellt keine Betreuer:innen" (z. B. eine Spalte pro AG und Semester)
- Abwesenheitszeiten der Betreuer:innen (eigene Tabelle mit `betreuer_id`, `von`, `bis`)
- Konfiguration der automatischen E-Mails (aktiv/inaktiv, Zeitabstände)
- Mindestanzahl von 10 Betreuer:innen im GP (kann aus `betreuer` abgeleitet werden)
