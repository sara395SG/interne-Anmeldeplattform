<?php

require_once "db.example.php";

session_start();

function loginUser($email, $password) {

    global $pdo;

    $sql = "SELECT * FROM users WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return "email";
    }

    if (!password_verify($password, $user['password'])) {
        return "password";
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    return true;
}

function logoutUser() {
    session_unset();
    session_destroy();
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /TPSE_Webanwendung/interne-Anmeldeplattform/index.php");
        exit;
    }
}

function requireRole($role) {
    requireLogin();

    if ($_SESSION['role'] !== $role) {
        header("Location: /TPSE_Webanwendung/interne-Anmeldeplattform/index.php");
        exit;
    }
}
