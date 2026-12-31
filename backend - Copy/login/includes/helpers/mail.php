<?php
/**
 * SMTP mailer wrapper using PHPMailer.
 * Targets PHP 7.4+.
 */

function send_mail(string $to, string $subject, string $html, string $text): bool
{
    try {
        require_once MAILER_DIR . '/Exception.php';
        require_once MAILER_DIR . '/PHPMailer.php';
        require_once MAILER_DIR . '/SMTP.php';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host     = MAIL_HOST;
        $mail->Port     = MAIL_PORT;
        $mail->CharSet  = 'UTF-8';
        $mail->SMTPAuth = MAIL_USER !== '';
        if ($mail->SMTPAuth) {
            $mail->Username = MAIL_USER;
            $mail->Password = MAIL_PASS;
        }
        if (MAIL_SECURE !== '') {
            $mail->SMTPSecure = MAIL_SECURE;
        } else {
            $mail->SMTPAutoTLS = false;
        }

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        return true;
    } catch (\Throwable $ex) {
        error_log('[RIAS mail] ' . $ex->getMessage());
        return false;
    }
}