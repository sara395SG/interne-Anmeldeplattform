
<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

require_once __DIR__ . '/../backend/EmailService.php';

$emailService = new EmailService();

// Replace with your own institutional email address
$recipient = 'sprakt3@ikp.tu-darmstadt.de';

if ($emailService->sendTestEmail($recipient)) {
    echo "Test email sent successfully!";
} else {
    echo "Failed to send test email.";
}

