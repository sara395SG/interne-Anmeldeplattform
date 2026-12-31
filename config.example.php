<?php

// Vorlage für die Konfiguration.
// Kopieren nach config.php und dort die echten Werte eintragen.
// config.php darf NICHT ins Repository (steht in .gitignore).
return [
    // Pfad der Anwendung im Browser, ohne http://IP, mit / am Anfang und ohne / am Ende.
    'base_url' => '/interne-Anmeldeplattform',

    // Datenbank
    'db_host' => 'localhost',
    'db_name' => 'interne_anmeldeplattform',
    'db_user' => 'root',
    'db_password' => '',

    // E-Mail-Versand (SMTP-Server des Instituts)
    'mail_host' => '',      // z. B. smtp.institut.example
    'mail_username' => '',  // Benutzername zur SMTP-Anmeldung (oft die E-Mail-Adresse des Kontos); leer = keine Anmeldung (z. B. Mailpit)
    'mail_password' => '',  // Passwort dieses Kontos
    'mail_from' => '',      // Absenderadresse, idealerweise eine NoReply-Adresse der IT
    'mail_port' => 465,     // 465 für 'ssl', 587 für 'tls'
    'mail_encryption' => 'ssl', // 'ssl', 'tls' oder 'none' (nur lokal)
];
