<?php

require_once __DIR__ . "/../backend/auth.php";

requireRole("Koordinator");

?>

<h1>Termine</h1>


<form action="../logout.php" method="POST">
    <button type="submit">Abmelden</button>
</form>