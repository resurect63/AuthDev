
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
        foreach ([
            'host',
            'username',
            'password',
            'from_address'
        ] as $field) {
            if (empty($this->config[$field])) {
                error_log('AuthDev mail configuration is incomplete.');
                return false;
            }
        }

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!filter_var($this->config['from_address'], FILTER_VALIDATE_EMAIL)) {
            error_log('AuthDev sender email address is invalid.');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->Port = (int) $this->config['port'];

            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->Timeout = 15;

            $encryption = strtolower((string) $this->config['encryption']);

            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                throw new RuntimeException('Unsupported SMTP encryption.');
            }

            $mail->setFrom(
                $this->config['from_address'],
                $this->config['from_name']
            );

            $mail->addAddress($recipient);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $plainText !== ''
                ? $plainText
                : strip_tags($html);

            return $mail->send();
        } catch (Throwable $exception) {
            error_log('AuthDev mail error: ' . $exception->getMessage());
            return false;
        }
    }
}
