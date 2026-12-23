-- Diese Datei ist für Standard-Testdaten-Tabellen-Einträge in der Datenbank auf der VM
-- (sie erstellt nicht die Datenbank!)
-- (sie erstellt nicht die Tabellen!)
-- (sie verändert nicht die Tabellenstrukur!)

-- Sie enthält ausschließlich Testdaten-Einträge, die beim Löschen und neu erstellen der Datenbank während der Entwicklung wieder hinzugefügt werden sollen.
-- 	- Einträge, die immer wieder wärend der Bearbeitung von Issues praktisch sind.
-- 	- Alle Teammitglieder können ab hier alle Testeinträge, die sie standardmäßig in der Datenbank auf der VM haben wollen hier hinzufügen.

-- =====================================================================

-- Bitte deployment.md 'Update der Anwendung' beachten und erst die 2 folgenden Schritte (in deployment.md erklärt) ausgeführt haben:

-- 1. Schritt: Datenbank auf der VM löschen und neu erstellen:
-- sudo mariadb -e "DROP DATABASE interne_anmeldeplattform; CREATE DATABASE interne_anmeldeplattform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"


-- 2. Schritt: Alle Tabellen aus database.sql anlegen:
-- sudo mariadb interne_anmeldeplattform < database/database.sql

-- =====================================================================

-- 3. Schritt: Die Testdaten dieser Datei eintragen:
-- sudo mariadb interne_anmeldeplattform < database/testInsertInto.sql

-- =====================================================================



-- Login-Daten von den Test-Benutzern 'TestKoord1' & 'TestAgl1' bitte nicht ständig ändern;
-- Es können auch weitere Standard-Benutzer hier hinzugefügt werden

INSERT INTO benutzer (
    name, 
    email, 
    rolle, 
    passwort_hash, 
    zugangsdaten_status,
    angelegt_am
) VALUES (
-- Login: koordinator1@test.de Passwort: Test1!
    'TestKoord1',
    'koordinator1@test.de',
    'Koordinator',
    '$2y$10$Ns/QpzYOGOdb5n0Yk8yhsuu3hhw77.HTbqFZOd/HXOtrExTAosxe6',
    'gesendet',
    '2026-12-22'
),
(
-- Login: agl1@test.de Passwort: Test1!
    'TestAgl1',
    'agl1@test.de',
    'AGL', 
    '$2y$10$Ns/QpzYOGOdb5n0Yk8yhsuu3hhw77.HTbqFZOd/HXOtrExTAosxe6', 
    'gesendet',
    '2026-12-22'
);
