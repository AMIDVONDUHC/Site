<?php
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendVerificationEmail($toEmail, $toName, $code) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.beget.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'hellocm4_1';
        $mail->Password = '123456Aa';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom('hellocm4_1@beget.com', 'Chudo-skazka');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Kod podtverzhdeniya';
        $mail->Body = "Vash kod: {$code}<br>Deystvitelen 15 minut.";
        $mail->AltBody = "Vash kod: {$code}\nDeystvitelen 15 minut.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail failed: " . $e->getMessage());
        return false;
    }
}
