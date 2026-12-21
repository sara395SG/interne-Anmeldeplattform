<?php

use PHPUnit\Framework\TestCase;

abstract class DatenbankTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        // Zugangsdaten aus den Umgebungsvariablen lesen.
        // Falls sie lokal nicht gesetzt sind, XAMPP-Standardwerte verwenden.
        $host = getenv('TEST_DB_HOST') ?: '127.0.0.1';
        $port = getenv('TEST_DB_PORT') ?: '3306';
        $name = getenv('TEST_DB_NAME') ?: 'interne_anmeldeplattform_test';
        $user = getenv('TEST_DB_USER') ?: 'root';
        $password = getenv('TEST_DB_PASSWORD') ?: '';

        // Schutz: Nur Datenbanken mit dem Suffix test zulassen.
        if (!str_ends_with($name, 'test')) {
            throw new RuntimeException(
                "Der Name der Testdatenbank muss auf test enden: $name"
            );
        }

        // Verbindung zur Testdatenbank herstellen.
        $this->pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
            ]
        );

        // Datenbank vor jedem Test neu aufbauen.
        $this->datenbankZuruecksetzen();
    }

    private function datenbankZuruecksetzen(): void
    {
        // Vorhandene Tabellen ermitteln.
        $tabellen = $this->pdo
            ->query('SHOW TABLES')
            ->fetchAll(PDO::FETCH_COLUMN);

        // Fremdschlüsselprüfungen vorübergehend deaktivieren.
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            // Alle vorhandenen Tabellen löschen.
            foreach ($tabellen as $tabelle) {
                $tabelle = str_replace('`', '``', $tabelle);
                $this->pdo->exec("DROP TABLE `$tabelle`");
            }
        } finally {
            // Fremdschlüsselprüfungen wieder aktivieren.
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Tabellen anhand des offiziellen Datenbankschemas neu erstellen.
        $datei = __DIR__ . '/../database/database.sql';
        $this->sqlDateiAusfuehren($datei);
    }

    private function sqlDateiAusfuehren(string $datei): void
    {
        // Inhalt der SQL-Datei lesen.
        $sql = file_get_contents($datei);

        if ($sql === false) {
            throw new RuntimeException("SQL-Datei nicht gefunden: $datei");
        }
        
        // Schutz: database.sql darf nicht in eine andere Datenbank wechseln.
        if (preg_match('/^\s*(USE|CREATE\s+(DATABASE|SCHEMA))\b/im', $sql)) {
            throw new RuntimeException(
                "database.sql darf kein USE oder CREATE DATABASE enthalten: $datei"
            );
        }

        // Native Prepared Statements erlauben nur eine Anweisung pro Aufruf.
        // Für die SQL-Datei daher vorübergehend emulierte Prepares verwenden.
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

        try {
            // Alle SQL-Anweisungen aus der Datei ausführen.
            $ergebnis = $this->pdo->query($sql);

            // Alle Ergebnisse abarbeiten. Fehler in späteren Anweisungen
            // werden erst hier als Exception gemeldet.
            while ($ergebnis->nextRowset()) {
                // Keine weitere Aktion nötig.
            }

            $ergebnis->closeCursor();
        } finally {
            // Für die Tests wieder echte Prepared Statements verwenden.
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
    }
}
