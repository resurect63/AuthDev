<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

final class Mailer
{
    private array $config;

    public function __construct()
    {
        $this->config = require dirname(__DIR__) . '/config/mail.php';
    }

    public function send(
        string $recipient,
        string $subject,
        string $html,
        string $plainText = ''
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->Port = $this->config['port'];
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);

            if ($this->config['encryption'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            $mail->setFrom(
                $this->config['from_address'],
                $this->config['from_name']
            );

            $mail->addAddress($recipient);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $plainText ?: strip_tags($html);

            return $mail->send();
        } catch (Exception $exception) {
            return false;
        }
    }
}
