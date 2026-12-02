-- Kompatibel mit MySQL 8.0.16+ und MariaDB 10.2.1+ (siehe Hinweise zu CHECK-Constraints)

SET NAMES utf8mb4;

CREATE TABLE ag (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name  VARCHAR(150) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ag_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ein Eintrag = ein Semester, FÜR das Betreuer:innen angemeldet werden (Anmeldesemester).
-- Das Folgesemester wird gegen Ende des laufenden Semesters angelegt.
-- anmeldung_start: Ab diesem Datum geht die Aufforderung an die AGL; danach laufen
--                  die Erinnerungen (14-Tage-Takt).
-- stichtag:        Meldefrist; liegt nach den Erinnerungen. NULL = noch nicht festgelegt.
CREATE TABLE semester (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bezeichnung     VARCHAR(20) NOT NULL,
    anmeldung_start DATE NOT NULL,
    stichtag        DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_semester_bezeichnung (bezeichnung)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AGL und Koordinatoren (Unterscheidung über rolle)
-- Hinweis: Der CHECK-Constraint wird erst ab MySQL 8.0.16 / MariaDB 10.2.1 durchgesetzt.
--          Auf älteren Versionen wird er ignoriert; die Anwendung muss dann prüfen.
CREATE TABLE benutzer (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(150) NOT NULL,
    email          VARCHAR(255) NOT NULL,
    passwort_hash  VARCHAR(255) NOT NULL,
    rolle          ENUM('AGL', 'KOORDINATOR') NOT NULL,
    ag_id          INT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_benutzer_email (email),
    UNIQUE KEY uq_benutzer_ag (ag_id),
    CONSTRAINT fk_benutzer_ag FOREIGN KEY (ag_id) REFERENCES ag (id),
    CONSTRAINT chk_benutzer_rolle_ag CHECK (
        (rolle = 'AGL' AND ag_id IS NOT NULL) OR
        (rolle = 'KOORDINATOR' AND ag_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Meldungen (Betreuer:innen pro Semester). Jede Person gehört zu genau einer AG.
-- praktikum: NULL erlaubt laut User Story ("optional GP oder FP");
--            laut Spezifikation tragen AGL die Zuweisung ein -> mit AG klären.
CREATE TABLE betreuer (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(150) NOT NULL,
    email        VARCHAR(255) NOT NULL,
    praktikum    ENUM('GP', 'FP') NULL,
    semester_id  INT UNSIGNED NOT NULL,
    ag_id        INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_betreuer_ag_semester (ag_id, semester_id),
    KEY idx_betreuer_semester (semester_id),
    CONSTRAINT fk_betreuer_semester FOREIGN KEY (semester_id)
        REFERENCES semester (id) ON DELETE CASCADE,
    CONSTRAINT fk_betreuer_ag FOREIGN KEY (ag_id) REFERENCES ag (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Protokoll der versendeten Mails an AGL (Grundlage für den täglichen Cron-Job).
-- Bewusst KEIN UNIQUE auf (benutzer_id, semester_id, typ), damit Koordinatoren
-- Erinnerungen manuell (auch mehrfach) auslösen können; die Idempotenz des
-- Cron-Jobs ergibt sich aus der Abfragelogik.
CREATE TABLE versendete_mail (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    benutzer_id     INT UNSIGNED NOT NULL,   -- betroffene AGL
    semester_id     INT UNSIGNED NOT NULL,   -- Anmeldesemester
    typ             ENUM('AUFFORDERUNG', 'ERINNERUNG_1', 'ERINNERUNG_2',
                         'ERINNERUNG_3', 'EHEMALIGE_ANFRAGE',
                         'ERINNERUNG_MANUELL') NOT NULL,
    gesendet_am     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ausgeloest_von  ENUM('AUTOMATISCH', 'MANUELL') NOT NULL DEFAULT 'AUTOMATISCH',
    PRIMARY KEY (id),
    KEY idx_mail_benutzer_semester (benutzer_id, semester_id, typ),
    CONSTRAINT fk_mail_benutzer FOREIGN KEY (benutzer_id)
        REFERENCES benutzer (id) ON DELETE CASCADE,
    CONSTRAINT fk_mail_semester FOREIGN KEY (semester_id)
        REFERENCES semester (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
