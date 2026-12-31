<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/mail.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/src/Exception.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function send_otp(string $email, string $code): bool
{
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 15;
        $mail->setFrom(MAIL_USERNAME, 'QuickPrint Queue');
        $mail->addAddress($email);
        $mail->Subject = 'Your QuickPrint Queue verification code';
        $mail->Body = "Your verification code is $code. It expires in 10 minutes.";
        return $mail->send();
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        return false;
    }
}

function start_otp(array $pending): bool
{
    $code = (string) random_int(100000, 999999);
    if (!send_otp($pending['email'], $code)) {
        return false;
    }
    $_SESSION['pending'] = array_merge($pending, ['code' => password_hash($code, PASSWORD_DEFAULT), 'sent' => time(), 'tries' => 0]);
    return true;
}
