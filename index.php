<?php

require_once "backend/auth.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];
    $result = loginUser($email, $password);

    if ($result === true) {
    
        if ($_SESSION["role"] === "AGL") {
            header("Location: agl.php");
            exit;
        }
    
        if ($_SESSION["role"] === "Koordinator") {
            header("Location: koordinator.php");
            exit;
        }
    
    } elseif ($result === "email") {
        $error = "E-Mail-Adresse ist falsch.";
    
    } elseif ($result === "password") {
        $error = "Passwort ist falsch.";
    }
}

?>


<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Anmeldeplattform</title>

    <link rel="stylesheet" href="frontend/css/style.css">
</head>

<body>

    <header>
        <h1>Anmeldeplattform</h1>
        <p>Unsere erste Version</p>
    </header>

    <main>
        
    <h2>Anmelden</h2>

<p>Bitte melden Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort an.</p>

<form method="POST" action="">

    <label for="email">E-Mail-Adresse:</label>
    <input type="email" id="email" name="email" required>

    <label for="password">Passwort:</label>
    <input type="password" id="password" name="password" required>

    <button type="submit">Anmelden</button>

</form>

<?php if ($error): ?>
    <p class="error"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>

    </main>

    <script src="frontend/js/script.js"></script>

</body>
</html>

