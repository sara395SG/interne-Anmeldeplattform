
<?php

// Datenbankverbindung herstellen
require __DIR__ . '/backend/db.php';

// Arbeitsgruppen aus der Datenbank auslesen
$stmt = $pdo->query("SELECT id, name FROM ag ORDER BY id ASC");
$arbeitsgruppen = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Datenbanktest</title>
</head>

<body>

    <h1>Datenbanktest erfolgreich!</h1>

    <p>Die Verbindung zur Datenbank wurde hergestellt.</p>

    <h2>Vorhandene Arbeitsgruppen:</h2>

    <?php if (count($arbeitsgruppen) > 0): ?>

        <ul>
            <?php foreach ($arbeitsgruppen as $ag): ?>
                <li>
                    <?php echo htmlspecialchars($ag['name']); ?>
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
