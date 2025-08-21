<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';

// === SMTP CONFIG — change to your SMTP ===
const SMTP_HOST = '';
const SMTP_PORT = 587;
const SMTP_USER = '';
const SMTP_PASS = '';
const SMTP_ENCRYPTION = PHPMailer::ENCRYPTION_STARTTLS; // or PHPMailer::ENCRYPTION_SMTPS
const MAIL_FROM = 'no-reply@example.com';
const MAIL_FROM_NAME = 'Mini App';
const ADMIN_EMAIL = 'admin@example.com';

/**
 * Send admin notification about a new registration.
 * Returns: true on success, false otherwise (won't break the flow).
 */
function send_admin_mail(array $payload): bool
{
    // If SMTP is not configured, skip gracefully
    if (SMTP_HOST === '' || SMTP_USER === '' || SMTP_PASS === '') {
        return false;
    }


    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;


        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress(ADMIN_EMAIL);
        $mail->Subject = 'New Registration';
        $mail->isHTML(true);


        $fullName = htmlspecialchars($payload['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($payload['email'] ?? '', ENT_QUOTES, 'UTF-8');
        $company = htmlspecialchars($payload['company'] ?? '', ENT_QUOTES, 'UTF-8');


        $mail->Body = "<h3>New Registration</h3>"
            . "<p><b>Full name:</b> {$fullName}</p>"
            . "<p><b>Email:</b> {$email}</p>"
            . "<p><b>Company:</b> {$company}</p>";


        $mail->AltBody = "New Registration\n"
            . "Full name: {$payload['full_name']}\n"
            . "Email: {$payload['email']}\n"
            . "Company: {$payload['company']}\n";


        return $mail->send();
    } catch (Exception $e) {
        return false; // Do not leak details to user
    }
}
