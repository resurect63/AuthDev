
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$verified = false;
$error = null;

$token = $_GET['token'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'This verification link is invalid.';
} else {
    try {
        $verified = $verification->verify($token);

        if (!$verified) {
            $error = 'This verification link is expired, invalid or already used.';
        }
    } catch (Throwable $exception) {
        error_log('AuthDev verification error: ' . $exception->getMessage());
        $error = 'Something went wrong. Please try again later.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#68734b">
    <title>Email Verification | AuthDev</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background: #f3f4ef;
            color: #25291f;
            font-family: Arial, sans-serif;
        }

        .card {
            width: 100%;
            max-width: 430px;
            padding: 38px 30px;
            text-align: center;
            background: #fff;
            border: 1px solid #e6e8df;
            border-radius: 16px;
            box-shadow: 0 16px 45px rgba(35, 40, 25, .07);
        }

        .brand {
            margin-bottom: 32px;
            color: #68734b;
            font-size: 27px;
            font-weight: 700;
        }

        .icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            font-size: 30px;
        }

        .icon.success {
            background: #edf4e7;
            color: #58743c;
        }

        .icon.error {
            background: #fff0ee;
            color: #a33c32;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 23px;
        }

        p {
            margin: 0;
            color: #777d70;
            font-size: 14px;
            line-height: 1.7;
        }

        .button {
            display: inline-block;
            margin-top: 26px;
            padding: 14px 28px;
            border-radius: 8px;
            background: #68734b;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .button:hover {
            background: #58633d;
        }

        .footer {
            margin-top: 28px;
            color: #929687;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">AuthDev</div>

        <?php if ($verified): ?>
            <div class="icon success">✓</div>
            <h1>Email Verified</h1>
            <p>
                Your email address has been successfully verified.
                Your account is now active.
            </p>
            <a class="button" href="login.php">Continue to Login</a>
        <?php else: ?>
            <div class="icon error">!</div>
            <h1>Verification Failed</h1>
            <p><?= Security::escape($error ?? 'Unable to verify your email.') ?></p>
            <a class="button" href="login.php">Back to Login</a>
        <?php endif; ?>

        <div class="footer">AuthDev · Secure Authentication</div>
    </main>
</body>
</html>
