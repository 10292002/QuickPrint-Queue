<?php
declare(strict_types=1);

require_once __DIR__ . '/mailer.php';

function notify(int $userId, string $message): void
{
    db()->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)')->execute([$userId, mb_substr($message, 0, 255)]);
}

function send_notice(string $email, string $subject, string $body): bool
{
    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_APP_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        $mail->Timeout = 10;
        $mail->setFrom(MAIL_USERNAME, 'QuickPrint Queue');
        $mail->addAddress($email);
        $mail->Subject = $subject;
        $mail->Body = $body;
        return $mail->send();
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        return false;
    }
}

function login_alert(array $user): void
{
    $when = (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('M j, Y g:i A');
    $text = "New login to your account on $when.";
    notify((int) $user['id'], $text);
    send_notice($user['email'], 'QuickPrint Queue login alert', "$text\nIf this was not you, reset your password.");
}
