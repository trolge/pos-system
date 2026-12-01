<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

function sendPasswordResetEmail(string $recipient, string $resetUrl): void
{
    $host = trim(envValue('SMTP_HOST'));
    $portValue = envValue('SMTP_PORT', '587');
    $username = envValue('SMTP_USERNAME');
    $password = envValue('SMTP_PASSWORD');
    $encryption = strtolower(trim(envValue('SMTP_ENCRYPTION', 'tls')));
    $fromAddress = trim(envValue('MAIL_FROM_ADDRESS'));
    $fromName = trim(envValue('MAIL_FROM_NAME', 'POS System'));

    if ($host === '' || !ctype_digit($portValue)) {
        throw new RuntimeException('SMTP_HOST and a valid SMTP_PORT must be configured.');
    }
    $port = (int) $portValue;
    if ($port < 1 || $port > 65535) {
        throw new RuntimeException('SMTP_PORT must be between 1 and 65535.');
    }
    if (($username === '') !== ($password === '')) {
        throw new RuntimeException('Configure both SMTP_USERNAME and SMTP_PASSWORD, or leave both empty.');
    }
    if (!in_array($encryption, ['tls', 'ssl'], true)) {
        throw new RuntimeException('SMTP_ENCRYPTION must be tls or ssl.');
    }
    if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('MAIL_FROM_ADDRESS must be a valid email address.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = $port;
    $mail->SMTPAuth = $username !== '';
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = $encryption === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom($fromAddress, $fromName);
    $mail->addAddress($recipient);
    $mail->isHTML(false);
    $mail->Subject = 'Reset your POS System password';
    $mail->Body = "A password reset was requested for your POS System account.\n\n"
        . "Use this link within 60 minutes to choose a new password:\n{$resetUrl}\n\n"
        . "If you did not request this, you can ignore this email.";
    $mail->send();
}

function passwordResetUrl(string $token): string
{
    $baseUrl = rtrim(trim(envValue('APP_BASE_URL')), '/');
    $parts = parse_url($baseUrl);
    if (!is_array($parts)
        || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower($parts['scheme']), ['https', 'http'], true)
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
    ) {
        throw new RuntimeException('APP_BASE_URL must be an absolute HTTPS URL.');
    }
    if (strtolower($parts['scheme']) !== 'https'
        && !in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '::1'], true)
    ) {
        throw new RuntimeException('APP_BASE_URL must use HTTPS outside localhost.');
    }

    return $baseUrl . '/reset-password.php?token=' . rawurlencode($token);
}
