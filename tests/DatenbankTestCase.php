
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

        // Schutz: Nur Datenbanken mit dem Suffix _test zulassen.
        if (!str_ends_with($name, 'test')) {
            throw new RuntimeException(
                "Der Name der Testdatenbank muss auf _test enden: $name"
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
            ]
        );
    }
}
