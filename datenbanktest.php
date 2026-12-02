
<?php

// Datenbankverbindung herstellen
require __DIR__ . '/backend/db.php';

$meldung = '';

// Wurde das Formular abgeschickt?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Eingegebenen Namen auslesen
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $meldung = 'Bitte gib einen Namen ein.';
    } else {

        // Neue Arbeitsgruppe in die Datenbank einfügen
        $stmt = $pdo->prepare(
            "INSERT INTO ag (name) VALUES (:name)"
        );

        $stmt->execute([
            'name' => $name
        ]);

        $meldung = 'Die Arbeitsgruppe wurde erfolgreich hinzugefügt!';
    }
}

// Alle Arbeitsgruppen auslesen
$stmt = $pdo->query("SELECT id, name FROM ag ORDER BY id ASC");
$arbeitsgruppen = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Arbeitsgruppen verwalten</title>
</head>

<body>

    <h1>Arbeitsgruppen verwalten</h1>

    <h2>Neue Arbeitsgruppe hinzufügen</h2>

    <form method="POST" action="datenbanktest.php">

        <label for="name">Name der Arbeitsgruppe:</label>

        <input
            type="text"
            id="name"
            name="name"
            required
        >

        <button type="submit">
            Arbeitsgruppe hinzufügen
        </button>

    </form>

    <?php if ($meldung !== ''): ?>
        <p>
            <?php echo htmlspecialchars($meldung); ?>
        </p>
    <?php endif; ?>

    <hr>

    <h2>Vorhandene Arbeitsgruppen</h2>

    <?php if (count($arbeitsgruppen) > 0): ?>

        <ul>
            <?php foreach ($arbeitsgruppen as $ag): ?>

                <li>
                    ID: <?php echo htmlspecialchars((string) $ag['id']); ?>
                    –
                    Name: <?php echo htmlspecialchars($ag['name']); ?>
                </li>

            <?php endforeach; ?>
        </ul>

    <?php else: ?>

        <p>Es wurden noch keine Arbeitsgruppen gefunden.</p>

    <?php endif; ?>

    <p>
        <a href="index.php">Zurück zur Startseite</a>
    </p>

</body>
</html>
