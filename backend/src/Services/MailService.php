<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    /** Envoie un e-mail texte, par SMTP ou dans un fichier selon MAIL_DRIVER. */
    public static function send(string $toEmail, string $toName, string $subject, string $body): void
    {
        if (($_ENV['MAIL_DRIVER'] ?? 'log') === 'smtp') {
            self::sendBySmtp($toEmail, $toName, $subject, $body);
            return;
        }

        self::writeToFile($toEmail, $toName, $subject, $body);
    }

    /** Mode développement : l'e-mail est écrit dans storage/mails/ au lieu d'être envoyé. */
    private static function writeToFile(string $toEmail, string $toName, string $subject, string $body): void
    {
        $dir = __DIR__ . '/../../storage/mails';

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $file = sprintf('%s/%s-%s.txt', $dir, date('Ymd-His'), bin2hex(random_bytes(4)));
        $content = "À : {$toName} <{$toEmail}>\nObjet : {$subject}\n\n{$body}";

        file_put_contents($file, $content);
    }

    private static function sendBySmtp(string $toEmail, string $toName, string $subject, string $body): void
    {
        $mail = new PHPMailer(true); // true : lève une exception en cas d'erreur

        $mail->isSMTP();
        $mail->Host = $_ENV['MAIL_HOST'];
        $mail->Port = (int) $_ENV['MAIL_PORT'];
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['MAIL_USERNAME'];
        $mail->Password = $_ENV['MAIL_PASSWORD'];
        $mail->SMTPSecure = $_ENV['MAIL_ENCRYPTION']; // "tls" ou "ssl"
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($_ENV['MAIL_FROM_ADDRESS'], $_ENV['MAIL_FROM_NAME']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
    }
}
