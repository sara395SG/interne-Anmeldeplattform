<?php

require_once "backend/auth.php";

requireRole("Koordinator");

?>

<h1>Koordinator Startseite</h1>

<form action="logout.php" method="POST">
    <button type="submit">Abmelden</button>
</form>