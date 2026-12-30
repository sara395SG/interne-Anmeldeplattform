<?php

require_once __DIR__ . "/../backend/auth.php";

requireRole("Koordinator");

?>

<h1>Koordinator Startseite</h1>

<form action="termine.php" method="POST">
    <button type="submit">Termine</button>
</form>

<form action="../logout.php" method="POST">
    <button type="submit">Abmelden</button>
</form>