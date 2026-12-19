<?php

require_once "backend/auth.php";

requireRole("AGL");

?>

<h1>AGL Startseite</h1>

<form action="logout.php" method="POST">
    <button type="submit">Abmelden</button>
</form>
