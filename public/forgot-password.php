
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyToken($_POST['_token'] ?? null)) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));

        if (!Validator::email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                $user = $userModel->findByEmail($email);

                if ($user) {
                    $token = $passwordReset->createToken((int) $user['id']);
                    $link = rtrim(APP_URL, '/') . '/reset-password.php?token=' . urlencode($token);

                    $safeLink = Security::escape($link);

                    $html = '
                    <!DOCTYPE html>
                    <html lang="en">
                    <head>
                        <meta charset="UTF-8">
                    </head>
                    <body style="margin:0;padding:35px 15px;background:#f5f6ef;font-family:Arial,sans-serif;color:#25291f;">
                        <div style="max-width:520px;margin:auto;padding:35px;background:#ffffff;border:1px solid #e5e9db;border-radius:16px;">
                            <h2 style="margin:0 0 15px;color:#526b2d;">Reset your password</h2>
                            <p style="font-size:14px;line-height:1.8;color:#737967;">We received a request to reset your AuthDev password. Use the button below to continue.</p>
                            <a href="' . $safeLink . '" style="display:inline-block;margin:20px 0;padding:14px 22px;background:#647d35;color:#ffffff;text-decoration:none;border-radius:9px;font-weight:bold;">Reset Password</a>
                            <p style="font-size:12px;line-height:1.7;color:#888f7c;">This link expires in 30 minutes. If you did not request this, you can ignore this email.</p>
                            <p style="margin-top:25px;font-size:12px;color:#a0a58f;">AUTHDEV</p>
                        </div>
                    </body>
                    </html>';

                    $mailer->send(
                        $user['email'],
                        'Reset Your AuthDev Password',
                        $html
                    );
                }

                $message = 'If an account exists for this email, a password reset link has been sent.';
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                $error = 'Unable to process your request right now. Please try again later.';
            }
        }
    }
}

$csrfToken = Security::token();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f6ef">
    <title>Forgot Password | AuthDev</title>
    <style>
        * { box-sizing: border-box; }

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
            background: #ffffff;
            border: 1px solid #e6e9dc;
            border-radius: 20px;
            box-shadow: 0 16px 45px rgba(40, 48, 25, 0.07);
        }

        .brand {
            margin-bottom: 30px;
            color: #647d35;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 26px;
            letter-spacing: -0.5px;
        }

        .description {
            margin: 0 0 28px;
            color: #777d6b;
            font-size: 14px;
            line-height: 1.8;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-size: 13px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #e0e4d7;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        input:focus {
            border-color: #829b51;
        }

        button {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            border: 0;
            border-radius: 10px;
            background: #647d35;
            color: #ffffff;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #52692b;
        }

        .message {
            margin-bottom: 20px;
            padding: 13px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.7;
        }

        .success {
            background: #edf4e5;
            color: #496d25;
        }

        .error {
            background: #faece9;
            color: #a64b3f;
        }

        .back {
            display: block;
            margin-top: 24px;
            text-align: center;
            color: #647d35;
            text-decoration: none;
            font-size: 13px;
        }

        @media (max-width: 480px) {
            .card { padding: 30px 22px; }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">AUTHDEV</div>

        <h1>Forgot Password?</h1>
        <p class="description">
            Enter your email address and we'll send you a secure password reset link.
        </p>

        <?php if ($message !== ''): ?>
            <div class="message success">
                <?= Security::escape($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= Security::escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="forgot-password.php">
            <input
                type="hidden"
                name="_token"
                value="<?= Security::escape($csrfToken) ?>"
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="you@example.com"
                autocomplete="email"
                maxlength="255"
                required
            >

            <button type="submit">Send Reset Link</button>
        </form>

        <a class="back" href="login.php">Back to Login</a>
    </main>
</body>
</html>
