<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function publicAccountMailer(): PHPMailer
{
    require_once Cdn_Path_ . 'vendor/autoload.php';

    $host = getenv('VALIMEX_SMTP_HOST');
    if (!$host) {
        throw new Exception('VALIMEX SMTP is not configured.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = (int) (getenv('VALIMEX_SMTP_PORT') ?: 587);
    $mail->Timeout = 12;
    $security = getenv('VALIMEX_SMTP_SECURITY') ?: PHPMailer::ENCRYPTION_STARTTLS;
    $mail->SMTPSecure = $security === 'none' ? '' : $security;
    $mail->SMTPAutoTLS = $security !== 'none';
    $mail->Username = getenv('VALIMEX_SMTP_USER') ?: '';
    $mail->Password = getenv('VALIMEX_SMTP_PASSWORD') ?: '';
    $mail->SMTPAuth = $mail->Username !== '';
    $from = getenv('VALIMEX_SMTP_FROM') ?: ($mail->Username ?: 'no-reply@vitliv.ma');
    $mail->setFrom($from, 'VALIMEX');
    $mail->CharSet = 'UTF-8';
    return $mail;
}

function valimexSellerVerificationRecord(string $token): string
{
    return 'v1:' . hash('sha256', $token) . ':' . (time() + 86400);
}

function sendSellerActivation(PHPMailer $mail, string $email, string $token): void
{
    $mail->addAddress($email);
    $mail->Subject = 'Vérifier votre adresse e-mail VALIMEX';
    $mail->Body = "Pour activer votre compte vendeur, ouvrez ce lien :\r\n\r\n"
        . Vendeur_URL_ . 'Verify_Email#activate=' . $token;
    $mail->send();
}
