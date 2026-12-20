-- =====================================================================
-- schema.sql  -  Datenbankschema der internen Anmeldeplattform
-- =====================================================================
-- Zielsystem : MySQL 8.0.16+ oder MariaDB 10.5+ (InnoDB, utf8mb4)
-- Ausfuehren : einmalig auf einer LEEREN Datenbank (scripts/install.php)
--              Die Datenbank selbst legt die Installation an, nicht diese Datei.
--
-- Grundregeln
--  * Personenbezogene Daten: nur Name und E-Mail-Adresse.
--  * Jede Tabelle, die Betreuer:innen-Daten enthaelt, haengt direkt oder
--    indirekt an "semester". Wird ein Semester geloescht, verschwinden
--    dadurch automatisch (ON DELETE CASCADE): Betreuer:innen, deren
--    Abwesenheiten, die AG-Angaben des Semesters und alle Mail-Protokoll-
--    Eintraege dieses Semesters. Die Loeschung muss deshalb nur EINE Zeile
--    in "semester" loeschen.
--  * Benutzer (AGL und Koordinatoren) werden nie automatisch geloescht.
--  * Passwoerter werden nur als Hash (password_hash) gespeichert.
--  * Zeiten werden von PHP in der Zeitzone Europe/Berlin geschrieben.
--  * Datumswerte, die ein Test simulieren muss (angelegt_am, versendet_am),
--    haben einen Standardwert, koennen aber vom Code explizit gesetzt werden.
--
-- Hinweis zu CHECK-Regeln auf Fremdschluessel-Spalten: MySQL verbietet sie
-- nur, wenn der Fremdschluessel eine Aktion CASCADE, SET NULL oder
-- SET DEFAULT hat (Fehler 3823). Mit RESTRICT/NO ACTION sind sie erlaubt.
-- Deshalb hat fk_benutzer_ag KEIN "ON UPDATE CASCADE" (ag_id aendert sich nie)
-- und die Regel "ein Koordinator hat keine AG" steht als CHECK in "benutzer".
-- Regeln auf Spalten mit CASCADE/SET NULL (z.B. mail_protokoll) werden
-- weiterhin im Code geprueft.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- ag : die Arbeitsgruppen
-- ---------------------------------------------------------------------
CREATE TABLE ag (
    ag_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name         VARCHAR(150)  NOT NULL,
    angelegt_am  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ag_id),
    UNIQUE KEY uq_ag_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- benutzer : Benutzer mit Anmeldung (AGL und Koordinatoren)
--  * Ein AGL kann hoechstens einer AG zugeordnet sein (ag_id),
--    eine AG hat hoechstens eine AGL (UNIQUE auf ag_id; mehrere
--    NULL-Werte sind erlaubt, daher koennen AGL-Konten ohne AG
--    und Koordinatoren ohne AG existieren).
--  * Koordinatoren haben ag_id = NULL (CHECK chk_benutzer_rolle_ag).
--  * Ein AGL-Benutzer kann ohne AG existieren, solange es noch nicht
--    zugeordnet ist; im Normalfall legt der Koordinator beides zusammen an.
--  * passwort_hash ist NULL, bis die ersten Zugangsdaten erzeugt wurden.
--    Ein Benutzer mit NULL-Hash kann sich nicht anmelden.
--  * Das Klartext-Passwort wird nie gespeichert und nie protokolliert.
-- ---------------------------------------------------------------------
CREATE TABLE benutzer (
    benutzer_id                       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name                           VARCHAR(150)  NOT NULL,
    email                          VARCHAR(254)  NOT NULL,
    rolle                          ENUM('AGL','Koordinator') NOT NULL,
    ag_id                          INT UNSIGNED  NULL,
    passwort_hash                  VARCHAR(255)  NULL,
    -- Stand der Zugangsdaten-Mail (Anzeige in koordinator/ags.php)
    zugangsdaten_status            ENUM('nicht_gesendet','gesendet','zustellung_fehlgeschlagen')
                                   NOT NULL DEFAULT 'nicht_gesendet',
    zugangsdaten_gesendet_am       DATETIME      NULL,
    -- Zeitpunkt der letzten "Passwort vergessen"-Anforderung (Sperre: 1x pro Stunde)
    letzte_passwort_anforderung_am DATETIME      NULL,
    angelegt_am                    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (benutzer_id),
    UNIQUE KEY uq_benutzer_email (email),
    UNIQUE KEY uq_benutzer_ag (ag_id),
    CONSTRAINT fk_benutzer_ag FOREIGN KEY (ag_id) REFERENCES ag (ag_id),
    CONSTRAINT chk_benutzer_rolle_ag CHECK (rolle = 'AGL' OR ag_id IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- semester : ein Semester samt den fuer DIESES Semester geltenden Terminen
--
-- Zeitlicher Ablauf (Tag 0 = anlege_datum), Standardwerte in Klammern:
--   Tag 0   Semester wird automatisch angelegt, Koordinatoren werden informiert
--   Tag 14  aufforderung_datum        (Aufforderung = 1. Mail, Meldung beginnt)
--   Tag 28  2. Mail (Erinnerung)      = aufforderung_datum + erinnerung_abstand_tage
--   Tag 42  3. Mail + Warnung an Koordinatoren
--   Tag 49  meldefrist_datum          (danach sind AGL gesperrt)
--   Tag 56  ehemalige Betreuer:innen anschreiben
--   danach  semesterbeginn_datum      (1.4. bzw. 1.10.)
--
-- Die Werte werden beim Anlegen aus "standardeinstellungen" KOPIERT.
-- Aenderungen an den Standardwerten wirken nur auf spaeter angelegte
-- Semester; ein laufendes Semester aendert sich nie von selbst.
--
-- status:
--   importiert    = vergangenes Semester, von Hand nachgetragen. Es werden
--                   keine Mails verschickt, es gibt keine Sperre.
--   aktiv         = Semester wird vom taeglichen Cron-Job betreut
--                   (Meldezeitraum bis zum semesterbeginn_datum).
--   abgeschlossen = Semester hat begonnen. Nur noch Verlauf und Quelle fuer
--                   "ehemalige Betreuer:innen anschreiben".
-- ---------------------------------------------------------------------
CREATE TABLE semester (
    semester_id                               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    semesterart                               ENUM('SoSe','WiSe') NOT NULL,
    -- Kalenderjahr, in dem das Semester beginnt (WiSe 2026/27 -> 2026)
    jahr                                      SMALLINT UNSIGNED NOT NULL,
    -- offizieller Beginn: 1.4. bzw. 1.10.
    semesterbeginn_datum                      DATE          NOT NULL,
    status                                    ENUM('importiert','aktiv','abgeschlossen') NOT NULL,
    -- Tag, an dem das Semester angelegt wurde (1.2. bzw. 1.8.); NULL bei "importiert"
    anlege_datum                              DATE          NULL,
    -- Termine (bei "importiert" NULL)
    aufforderung_datum                        DATE          NULL,
    -- letzter Tag, an dem AGL noch Aenderungen machen duerfen (bis 23:59 Uhr, noch zu bestaetigen)
    meldefrist_datum                          DATE          NULL,
    -- Rhythmus
    erinnerung_abstand_tage                   SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    -- Aufforderung zaehlt als erste Mail: 3 = Aufforderung + 2 Erinnerungen
    max_aufforderung_und_erinnerungen         TINYINT UNSIGNED NOT NULL DEFAULT 3,
    -- Tage nach der LETZTEN Erinnerung, bis ehemalige Betreuer:innen angeschrieben werden
    ehemalige_betreuer_anschreiben_nach_tagen SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    mindestanzahl_betreuer_gp                 SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    -- Schalter fuer die automatischen Mails dieses Semesters
    mail_aufforderung_aktiv                   TINYINT(1)    NOT NULL DEFAULT 1,
    mail_erinnerung_aktiv                     TINYINT(1)    NOT NULL DEFAULT 1,
    mail_koordinatoren_warnung_aktiv          TINYINT(1)    NOT NULL DEFAULT 1,
    mail_ehemalige_betreuer_aktiv             TINYINT(1)    NOT NULL DEFAULT 1,
    mail_gp_warnung_aktiv                     TINYINT(1)    NOT NULL DEFAULT 1,
    angelegt_am                               DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (semester_id),
    UNIQUE KEY uq_semester_art_jahr (semesterart, jahr),
    CONSTRAINT chk_semester_abstand  CHECK (erinnerung_abstand_tage >= 1),
    CONSTRAINT chk_semester_maxmails CHECK (max_aufforderung_und_erinnerungen >= 1),
    CONSTRAINT chk_semester_termine  CHECK (
        aufforderung_datum IS NULL OR meldefrist_datum IS NULL
        OR meldefrist_datum >= aufforderung_datum),
    CONSTRAINT chk_semester_aktiv_hat_termine CHECK (
        status = 'importiert'
        OR (anlege_datum IS NOT NULL AND aufforderung_datum IS NOT NULL AND meldefrist_datum IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- standardeinstellungen : genau EINE Zeile (einstellungen_id = 1)
--  Vorlage fuer jedes neu angelegte Semester. Alle Tage zaehlen ab dem
--  Anlegetag (Tag 0). Datumsangaben ohne Jahr im Format 'MM-TT'.
--  Die Aufbewahrungsdauer (Daten von 3 Semestern zurueck loeschen) ist
--  absichtlich KEINE Einstellung, sondern fest im Code
--  (backend/services/fristen.php), damit sie nicht versehentlich
--  verlaengert wird.
-- ---------------------------------------------------------------------
CREATE TABLE standardeinstellungen (
    einstellungen_id                          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    sommersemester_anlege_tag                 CHAR(5)  NOT NULL DEFAULT '02-01',
    sommersemester_beginn_tag                 CHAR(5)  NOT NULL DEFAULT '04-01',
    wintersemester_anlege_tag                 CHAR(5)  NOT NULL DEFAULT '08-01',
    wintersemester_beginn_tag                 CHAR(5)  NOT NULL DEFAULT '10-01',
    aufforderung_nach_tagen                   SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    meldefrist_nach_tagen                     SMALLINT UNSIGNED NOT NULL DEFAULT 49,
    erinnerung_abstand_tage                   SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    max_aufforderung_und_erinnerungen         TINYINT UNSIGNED  NOT NULL DEFAULT 3,
    ehemalige_betreuer_anschreiben_nach_tagen SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    mindestanzahl_betreuer_gp                 SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    mail_aufforderung_aktiv                   TINYINT(1) NOT NULL DEFAULT 1,
    mail_erinnerung_aktiv                     TINYINT(1) NOT NULL DEFAULT 1,
    mail_koordinatoren_warnung_aktiv          TINYINT(1) NOT NULL DEFAULT 1,
    mail_ehemalige_betreuer_aktiv             TINYINT(1) NOT NULL DEFAULT 1,
    mail_gp_warnung_aktiv                     TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (einstellungen_id),
    CONSTRAINT chk_standard_eine_zeile CHECK (einstellungen_id = 1),
    CONSTRAINT chk_standard_abstand    CHECK (erinnerung_abstand_tage >= 1),
    CONSTRAINT chk_standard_termine    CHECK (meldefrist_nach_tagen >= aufforderung_nach_tagen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO standardeinstellungen (einstellungen_id) VALUES (1);

-- ---------------------------------------------------------------------
-- ag_angabe_je_semester : Angaben einer AG fuer ein bestimmtes Semester
--  Eine Zeile entsteht erst, wenn es etwas anzugeben gibt (z.B. die AGL
--  setzt "Wir stellen keine Betreuer:innen"). Fehlt die Zeile, gilt der
--  Standard (stellt_keine_betreuer = 0).
--  "AG hat gemeldet" wird NICHT gespeichert, sondern aus "betreuer"
--  abgeleitet (mindestens ein Eintrag fuer AG + Semester).
-- ---------------------------------------------------------------------
CREATE TABLE ag_angabe_je_semester (
    ag_id                 INT UNSIGNED NOT NULL,
    semester_id           INT UNSIGNED NOT NULL,
    stellt_keine_betreuer TINYINT(1)   NOT NULL DEFAULT 0,
    geaendert_am          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ag_id, semester_id),
    CONSTRAINT fk_agangabe_ag FOREIGN KEY (ag_id) REFERENCES ag (ag_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_agangabe_semester FOREIGN KEY (semester_id) REFERENCES semester (semester_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- betreuer : gemeldete Betreuer:innen, eine Zeile pro Person UND Semester
--  Dieselbe Person in zwei Semestern = zwei Zeilen. Das haelt die
--  Loeschung einfach (Semester loeschen -> alles weg).
--  * Eine Person gehoert pro Semester zu genau einer AG.
--  * Dieselbe E-Mail darf pro Semester nur einmal vorkommen.
--  * Ein AG-Wechsel ist eine Aenderung von ag_id (nur Koordinatoren).
--  * praktikum_art: GP oder FP (vollstaendige Namen mit dem Auftraggeber
--    klaeren und in der Doku ergaenzen). NULL = nicht angegeben.
--  * eingetragen_von_benutzer_id: nur zur Nachvollziehbarkeit (AGL oder
--    Koordinator); wird NULL, wenn der Benutzer geloescht wird.
-- ---------------------------------------------------------------------
CREATE TABLE betreuer (
    betreuer_id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    semester_id              INT UNSIGNED  NOT NULL,
    ag_id                    INT UNSIGNED  NOT NULL,
    name                     VARCHAR(150)  NOT NULL,
    email                    VARCHAR(254)  NOT NULL,
    praktikum_art            ENUM('GP','FP') NULL,
    eingetragen_von_benutzer_id INT UNSIGNED  NULL,
    angelegt_am              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    geaendert_am             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (betreuer_id),
    UNIQUE KEY uq_betreuer_semester_email (semester_id, email),
    KEY idx_betreuer_semester_ag (semester_id, ag_id),
    KEY idx_betreuer_email (email),
    CONSTRAINT fk_betreuer_semester FOREIGN KEY (semester_id) REFERENCES semester (semester_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_betreuer_ag FOREIGN KEY (ag_id) REFERENCES ag (ag_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_betreuer_eingetragen_von FOREIGN KEY (eingetragen_von_benutzer_id) REFERENCES benutzer (benutzer_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- abwesenheit : Abwesenheitszeitraeume einer Betreuungsperson (Erweiterung)
--  Wird mit der Person geloescht (und damit mit dem Semester).
-- ---------------------------------------------------------------------
CREATE TABLE abwesenheit (
    abwesenheit_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    betreuer_id    INT UNSIGNED NOT NULL,
    von_datum      DATE         NOT NULL,
    bis_datum      DATE         NOT NULL,
    PRIMARY KEY (abwesenheit_id),
    KEY idx_abwesenheit_betreuer (betreuer_id),
    CONSTRAINT chk_abwesenheit_zeitraum CHECK (bis_datum >= von_datum),
    CONSTRAINT fk_abwesenheit_betreuer FOREIGN KEY (betreuer_id) REFERENCES betreuer (betreuer_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- mail_protokoll : jede versendete oder fehlgeschlagene Mail
--  Zwecke: (1) Doppelversand verhindern, (2) fehlgeschlagene Mails fuer
--  Koordinatoren sichtbar machen.
--  NIEMALS den Mailtext speichern (er kann ein Klartext-Passwort enthalten)
--  und die Fehlermeldung vor dem Speichern von Passwoertern befreien.
--
--  mail_art / laufende_nummer:
--    aufforderung                     laufende_nummer = 1
--    erinnerung                       laufende_nummer = 2, 3, ...
--    koordinatoren_warnung_ohne_meldung  (Mail mit der letzten Erinnerung)
--    ehemalige_betreuer_anschreiben   Empfaenger = Betreuer:in, semester_id = aktuelles Semester
--    gp_warnung                       am Tag der Meldefrist
--    semester_angelegt                Information an die Koordinatoren
--    zugangsdaten                     Erst-Versand, erneuter Versand, "Passwort vergessen"
--
--  Doppelversand-Schutz: eindeutigkeits_schluessel wird NUR bei Status
--  'gesendet' gesetzt, z.B. "aufforderung|<semester_id>|<email>|1".
--  Mehrere NULL-Werte sind erlaubt, fehlgeschlagene Versuche blockieren
--  also keinen neuen Versuch. Ob manuelle Erinnerungen fuer den Rhythmus
--  zaehlen, ist noch offen: Schluessel dann bei ausloeser='manuell' NULL lassen.
--
--  Loeschung: jede Zeile haengt an einem Semester ODER an einem Benutzer
--  (Pflicht, im Code geprueft) und verschwindet mit diesem.
-- ---------------------------------------------------------------------
CREATE TABLE mail_protokoll (
    mail_protokoll_id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    mail_art                  ENUM('zugangsdaten','semester_angelegt','aufforderung','erinnerung',
                                   'koordinatoren_warnung_ohne_meldung',
                                   'ehemalige_betreuer_anschreiben','gp_warnung') NOT NULL,
    ausloeser                 ENUM('automatisch','manuell') NOT NULL DEFAULT 'automatisch',
    laufende_nummer           TINYINT UNSIGNED NULL,
    semester_id               INT UNSIGNED NULL,
    ag_id                     INT UNSIGNED NULL,
    empfaenger_benutzer_id       INT UNSIGNED NULL,
    empfaenger_email          VARCHAR(254) NOT NULL,
    status                    ENUM('gesendet','fehlgeschlagen') NOT NULL,
    fehlermeldung             VARCHAR(500) NULL,
    eindeutigkeits_schluessel VARCHAR(255) NULL,
    versendet_am              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (mail_protokoll_id),
    UNIQUE KEY uq_mail_eindeutigkeit (eindeutigkeits_schluessel),
    KEY idx_mail_semester_art (semester_id, mail_art),
    KEY idx_mail_empfaenger (empfaenger_email),
    KEY idx_mail_status (status, versendet_am),
    CONSTRAINT fk_mail_semester FOREIGN KEY (semester_id) REFERENCES semester (semester_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mail_ag FOREIGN KEY (ag_id) REFERENCES ag (ag_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_mail_benutzer FOREIGN KEY (empfaenger_benutzer_id) REFERENCES benutzer (benutzer_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cron_status : genau EINE Zeile; Lebenszeichen des taeglichen Cron-Jobs
--  Anzeige auf der Startseite der Koordinatoren, rot, wenn der letzte
--  erfolgreiche Abschluss laenger als 2 Tage zurueckliegt.
-- ---------------------------------------------------------------------
CREATE TABLE cron_status (
    cron_status_id                     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    letzter_start_am                   DATETIME NULL,
    letzter_erfolgreicher_abschluss_am DATETIME NULL,
    -- Datum, fuer das der letzte Lauf gerechnet hat (bei simuliertem Datum abweichend)
    letzter_lauf_fuer_datum            DATE     NULL,
    letzte_fehlermeldung               VARCHAR(1000) NULL,
    PRIMARY KEY (cron_status_id),
    CONSTRAINT chk_cron_eine_zeile CHECK (cron_status_id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cron_status (cron_status_id) VALUES (1);