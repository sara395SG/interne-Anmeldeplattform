
<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();


// Include the database connection file.
// This file creates the PDO connection used to communicate with the database.
require_once "db.php";

// Start a new session or resume an existing one.
// Sessions allow us to store information about the currently logged-in user.
session_start();


// Function to log a user into the application.
// The email and password are provided by the login form.
function loginUser($email, $password) {

    // Make the global database connection variable $pdo
    // accessible inside this function.
    global $pdo;

    // SQL query to find a user with the email address entered.
    // The :email placeholder helps prevent SQL injection.
    $sql = "SELECT * FROM users WHERE email = :email";

    // Prepare the SQL statement before executing it.
    $stmt = $pdo->prepare($sql);

    // Execute the query and insert the submitted email address
    // into the :email placeholder.
    $stmt->execute(['email' => $email]);

    // Fetch the matching user from the database.
    // PDO::FETCH_ASSOC returns the result as an associative array,
    // allowing us to access values using column names.
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check whether a user with the entered email address exists.
    // If no matching user is found, return "email".
    if (!$user) {
        return "email";
    }

    // Verify the entered password against the hashed password
    // stored in the database.
    // If the password is incorrect, return "password".
    if (!password_verify($password, $user['password'])) {
        return "password";
    }

    // Generate a new session ID after successful login.
    // This helps protect against session fixation attacks.
    session_regenerate_id(true);

    // Store the user's ID in the session.
    // This allows the application to recognize the logged-in user.
    $_SESSION['user_id'] = $user['id'];

    // Store the user's email address in the session.
    $_SESSION['email'] = $user['email'];

    // Store the user's role in the session.
    // This information is used to control access to certain pages.
    $_SESSION['role'] = $user['role'];

    // Return true to indicate that the login was successful.
    return true;
}


// Function to log out the currently logged-in user.
function logoutUser() {

    // Remove all session variables.
    // This clears the stored user information.
    session_unset();

    // Destroy the current session.
    // The user is no longer recognized as logged in.
    session_destroy();
}


// Function to check whether a user is logged in.
// If the user is not logged in, they are redirected to the login page.
function requireLogin() {

    // Check whether the session contains a user ID.
    // If no user ID exists, the user is not logged in.
    if (!isset($_SESSION['user_id'])) {

        // Redirect the user to the login page.
        // The absolute URL path points to the project's index.php file.
        header("Location: /TPSE_Webanwendung/interne-Anmeldeplattform/index.php");

        // Stop executing the remaining PHP code.
        exit;
    }
}


// Function to check whether a logged-in user has the required role.
// The required role is passed as a parameter.
function requireRole($role) {

    // First check whether the user is logged in.
    // If not, requireLogin() redirects them to the login page.
    requireLogin();

    // Compare the user's actual role stored in the session
    // with the role required to access the page.
    if ($_SESSION['role'] !== $role) {

        // If the user's role does not match the required role,
        // redirect them to the login page.
        header("Location: /TPSE_Webanwendung/interne-Anmeldeplattform/index.php");

        // Stop executing the remaining PHP code.
        exit;
    }
}
