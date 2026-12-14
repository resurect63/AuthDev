
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$token = $_GET['token'] ?? '';
$success = false;
$message = 'The verification link is invalid or has expired.';

if (is_string($token) && $token !== '') {
    try {
        $success = $verification->verify($token);

        if ($success) {
            $message = 'Your email address has been successfully verified.';
        }
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $message = 'Something went wrong. Please try again later.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f6ef">
    <title>Email Verification | AuthDev</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f5f6ef;
            color: #24271e;
            font-family: Arial, sans-serif;
        }

        .card {
            width: 100%;
            max-width: 430px;
            padding: 38px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #e6e9dc;
            border-radius: 20px;
            box-shadow: 0 16px 45px rgba(40, 48, 25, 0.07);
        }

        .icon {
            width: 62px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            border-radius: 18px;
            font-size: 27px;
            font-weight: bold;
        }

        .icon.success {
            color: #496d25;
            background: #edf4e5;
        }

        .icon.error {
            color: #a64b3f;
            background: #faece9;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 25px;
            letter-spacing: -0.5px;
        }

        p {
            margin: 0;
            color: #777d6b;
            font-size: 14px;
            line-height: 1.8;
        }

        .button {
            display: block;
            margin-top: 28px;
            padding: 14px 20px;
            border-radius: 11px;
            background: #647d35;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: background 0.2s ease;
        }

        .button:hover {
            background: #52692b;
        }

        .brand {
            margin-top: 25px;
            color: #a0a58f;
            font-size: 12px;
            letter-spacing: 1px;
        }

        @media (max-width: 480px) {
            .card {
                padding: 30px 22px;
            }
        }
    </style>
</head>
<body>

    <main class="card">
        <div class="icon <?= $success ? 'success' : 'error' ?>">
            <?= $success ? '✓' : '!' ?>
        </div>

        <h1>
            <?= $success ? 'Email Verified' : 'Verification Failed' ?>
        </h1>

        <p>
            <?= Security::escape($message) ?>
        </p>

        <a class="button" href="login.php">
            Continue to Login
        </a>

        <div class="brand">AUTHDEV</div>
    </main>

</body>
</html>
