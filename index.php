
<?php

// Include the authentication file.
// This file contains the login, logout and access-control functions.
require_once "backend/auth.php";

// Initialize an empty error message.
// If login fails, this variable will contain the corresponding error.
$error = "";


// Check whether the form has been submitted using the POST method.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get the email address entered by the user in the login form.
    $email = $_POST["email"];

    // Get the password entered by the user in the login form.
    $password = $_POST["password"];

    // Call the loginUser() function to check the login credentials.
    // The function returns true if the login is successful,
    // "email" if the email address is incorrect,
    // or "password" if the password is incorrect.
    $result = loginUser($email, $password);


    // Check whether the login was successful.
    if ($result === true) {

        // Check whether the logged-in user has the role "AGL".
        // If so, redirect them to the AGL page.
        if ($_SESSION["role"] === "AGL") {
            header("Location: agl.php");
            exit;
        }

        // Check whether the logged-in user has the role "Koordinator".
        // If so, redirect them to the coordinator page.
        if ($_SESSION["role"] === "Koordinator") {
            header("Location: koordinator.php");
            exit;
        }

    // If the login function returns "email",
    // display an error message indicating that the email is incorrect.
    } elseif ($result === "email") {
        $error = "E-Mail-Adresse ist falsch.";

    // If the login function returns "password",
    // display an error message indicating that the password is incorrect.
    } elseif ($result === "password") {
        $error = "Passwort ist falsch.";
    }
}

?>


<!DOCTYPE html>
<html lang="de">
<head>

    <!-- Defines the character encoding as UTF-8.
         This ensures that German special characters are displayed correctly. -->
    <meta charset="UTF-8">

    <!-- Makes the website responsive and adapts its layout
         to different screen sizes, especially mobile devices. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Defines the title displayed in the browser tab. -->
    <title>Anmeldeplattform</title>

    <!-- Includes the external CSS file responsible for the page's styling. -->
    <link rel="stylesheet" href="frontend/css/style.css">

</head>

<body>

    <!-- Header section containing the application name and subtitle. -->
    <header>
        <h1>Anmeldeplattform</h1>
        <p>Unsere erste Version</p>
    </header>

    <!-- Main section containing the login form and error messages. -->
    <main>

        <!-- Heading of the login section. -->
        <h2>Anmelden</h2>

        <!-- Instructions telling users to enter their login credentials. -->
        <p>Bitte melden Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort an.</p>

        <!-- Login form.
             method="POST" sends the entered information to the server.
             action="" submits the form to the current page (index.php). -->
        <form method="POST" action="">

            <!-- Label and input field for the user's email address.
                 type="email" checks that the entered value has a valid email format.
                 required prevents submission if the field is empty. -->
            <label for="email">E-Mail-Adresse:</label>
            <input type="email" id="email" name="email" required>

            <!-- Label and input field for the user's password.
                 type="password" hides the entered characters.
                 required ensures that the field cannot be left empty. -->
            <label for="password">Passwort:</label>
            <input type="password" id="password" name="password" required>

            <!-- Button that submits the login form. -->
            <button type="submit">Anmelden</button>

        </form>

        <!-- Check whether an error message exists.
             If an error occurred during login, display it below the form.
             htmlspecialchars() prevents HTML code from being interpreted
             as executable markup when displaying the message. -->
        <?php if ($error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="datenbanktest.php">
            <button type="button">Beliebige Tabelle füllen</button>
        </a>
        
        <a href="login.php">
            <button type="button">Login</button>
        </a>

    </main>

    <!-- Includes the external JavaScript file for additional page functionality. -->
    <script src="frontend/js/script.js"></script>

</body>
</html>
