<?php

declare(strict_types=1);

final class Captcha
{
    private array $config;

    public function __construct()
    {
        $this->config = require dirname(__DIR__) . '/config/captcha.php';
    }

    public function verify(?string $response, ?string $ip = null): bool
    {
        $secret = $this->config['secret_key'];

        if ($secret === '' || !is_string($response) || $response === '') {
            return false;
        }

        if (!function_exists('curl_init')) {
            return false;
        }

        $curl = curl_init($this->config['verify_url']);

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => $secret,
                'response' => $response,
                'remoteip' => $ip,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->config['timeout'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $result = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if (!is_string($result) || $status !== 200) {
            return false;
        }

        $data = json_decode($result, true);

        return is_array($data)
            && ($data['success'] ?? false) === true;
    }
}
