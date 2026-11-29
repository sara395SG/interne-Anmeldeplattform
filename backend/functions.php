<?php

function passwordGen() {
    $characters = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
    $password = "";

    for ($i = 0; $i < 15; $i++) {
        $randomIndex = random_int(0, strlen($characters) - 1);
        $randomValue = $characters[$randomIndex];
        $password .= $randomValue;
    }

    return $password;
}

function generateHashedPassword() {
    return password_hash(passwordGen(), PASSWORD_DEFAULT);
}
