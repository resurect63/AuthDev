
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$errors = [];
$success = false;

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateKey = 'forgot-password:' . $ip;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(
        is_string($_POST['email'] ?? null)
            ? $_POST['email']
            : ''
    );

    $csrfToken = $_POST['_token'] ?? null;

    if (!Security::verifyToken(
        is_string($csrfToken) ? $csrfToken : null
    )) {
        $errors[] = 'Your session expired. Please refresh the page.';
    } elseif ($rateLimiter->tooManyAttempts($rateKey, 3, 900)) {
        $errors[] = 'Too many requests. Please try again in 15 minutes.';
    } elseif (!Validator::email($email)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $rateLimiter->hit($rateKey);

        try {
            $user = $userModel->findByEmail($email);

            if ($user && (bool) $user['email_verified']) {
                $token = $passwordReset->createToken(
                    (int) $user['id']
                );

                $resetUrl = rtrim(APP_URL, '/')
                    . '/reset-password.php?token='
                    . urlencode($token);

                $safeResetUrl = Security::escape($resetUrl);

                $html = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Password Reset</title>
                </head>
                <body style="margin:0;padding:40px 16px;background:#f3f4ef;font-family:Arial,sans-serif;color:#25291f;">
                    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
                        <div style="padding:30px;background:#68734b;text-align:center;color:#ffffff;">
                            <h1 style="margin:0;font-size:26px;">AuthDev</h1>
                            <p style="margin:10px 0 0;color:#e8ebdf;">Password recovery</p>
                        </div>
                        <div style="padding:34px 30px;text-align:center;">
                            <h2 style="margin:0 0 16px;">Reset your password</h2>
                            <p style="line-height:1.7;color:#62675b;">
                                We received a request to reset your AuthDev account password.
                            </p>
                            <a href="' . $safeResetUrl . '" style="display:inline-block;margin:20px 0;padding:14px 28px;background:#68734b;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">
                                Reset Password
                            </a>
                            <p style="font-size:13px;color:#777d70;">
                                This link expires in 30 minutes.
                            </p>
                            <p style="font-size:12px;color:#929687;">
                                If you did not request this, you can safely ignore this email.
                            </p>
                        </div>
                        <div style="padding:18px;text-align:center;background:#f7f8f4;color:#858a7c;font-size:12px;">
                            AuthDev · Secure Authentication
                        </div>
                    </div>
                </body>
                </html>';

                $sent = $mailer->send(
                    (string) $user['email'],
                    'Reset your AuthDev password',
                    $html,
                    'Reset your password: ' . $resetUrl
                );

                if (!$sent) {
                    error_log('AuthDev could not send a password reset email.');
                }
            }

            $success = true;
            $_SESSION['_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $exception) {
            error_log('AuthDev password recovery error: ' . $exception->getMessage());
            $errors[] = 'Something went wrong. Please try again later.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#68734b">
    <title>Forgot Password | AuthDev</title>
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
            padding: 36px;
            background: #fff;
            border: 1px solid #e6e8df;
            border-radius: 16px;
            box-shadow: 0 16px 45px rgba(35, 40, 25, .07);
        }

        .brand {
            margin-bottom: 30px;
            text-align: center;
            color: #68734b;
            font-size: 27px;
            font-weight: 700;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 23px;
        }

        .subtitle {
            margin: 0 0 25px;
            color: #777d70;
            font-size: 14px;
            line-height: 1.7;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            height: 47px;
            padding: 0 13px;
            border: 1px solid #dfe2d7;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #68734b;
            box-shadow: 0 0 0 3px rgba(104, 115, 75, .12);
        }

        button {
            width: 100%;
            height: 48px;
            margin-top: 20px;
            border: 0;
            border-radius: 8px;
            background: #68734b;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background: #58633d;
        }

        .message {
            margin-bottom: 18px;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        .success {
            background: #edf4e7;
            color: #45612e;
        }

        .error {
            background: #fff0ee;
            color: #a33c32;
        }

        .footer {
            margin: 22px 0 0;
            text-align: center;
            font-size: 13px;
        }

        a {
            color: #68734b;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .card {
                padding: 26px 20px;
            }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">AuthDev</div>

        <h1>Forgot Password?</h1>
        <p class="subtitle">
            Enter your account email address. If an eligible account exists,
            we will send you a password reset link.
        </p>

        <?php foreach ($errors as $error): ?>
            <div class="message error">
                <?= Security::escape($error) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($success): ?>
            <div class="message success">
                If an eligible account exists, a password reset email has been sent.
                Please check your inbox.
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <input
                    type="hidden"
                    name="_token"
                    value="<?= Security::escape(Security::token()) ?>"
                >

                <label for="email">Email Address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    maxlength="255"
                    required
                >

                <button type="submit">Send Reset Link</button>
            </form>
        <?php endif; ?>

        <p class="footer">
            <a href="login.php">Back to Login</a>
        </p>
    </main>
</body>
</html>
