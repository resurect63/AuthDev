<?php

declare(strict_types=1);

return [
    'provider' => 'recaptcha_v2',
    'site_key' => getenv('RECAPTCHA_SITE_KEY') ?: '',
    'secret_key' => getenv('RECAPTCHA_SECRET_KEY') ?: '',
    'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
    'timeout' => 10,
];
