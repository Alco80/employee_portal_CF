<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

function sendPasswordResetEmail(string $recipientEmail, string $resetUrl): bool
{
    $mail = new PHPMailer(true);

    $smtpHost = getenv('SMTP_HOST') ?: '';
    $smtpPort = (int) (getenv('SMTP_PORT') ?: 587);
    $smtpUsername = getenv('SMTP_USERNAME') ?: '';
    $smtpPassword = getenv('SMTP_PASSWORD') ?: '';
    $smtpEncryption = getenv('SMTP_ENCRYPTION') ?: 'tls';
    $fromEmail = getenv('MAIL_FROM_ADDRESS') ?: 'no-reply@localhost';
    $fromName = getenv('MAIL_FROM_NAME') ?: 'Comfort Foods';

    if ($smtpHost === '' || $smtpUsername === '' || $smtpPassword === '') {
        error_log('SMTP configuration is incomplete. Set SMTP_HOST, SMTP_USERNAME, and SMTP_PASSWORD.');
        return false;
    }

    try {
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->Port = $smtpPort;

        if ($smtpEncryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($recipientEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Reset your Comfort Foods password';
        $mail->Body = '<p>Hello,</p>'
            . '<p>We received a request to reset your password.</p>'
            . '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Reset my password</a></p>'
            . '<p>This link expires in one hour. If you did not request this, ignore this email.</p>';
        $mail->AltBody = "Hello,\r\n\r\nWe received a request to reset your password.\r\n\r\n"
            . 'Reset your password: ' . $resetUrl
            . "\r\n\r\nThis link expires in one hour. If you did not request this, ignore this email.";

        $mail->send();
        return true;
    } catch (Exception $mailError) {
        error_log('PHPMailer error: ' . $mailError->getMessage());
        return false;
    }
}
