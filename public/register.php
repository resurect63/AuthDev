
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$errors = [];
$success = false;
$username = '';
$email = '';

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateKey = 'register:' . $ip;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $csrfToken = $_POST['_token'] ?? null;
    $captchaResponse = $_POST['g-recaptcha-response'] ?? null;

    if (!Security::verifyToken(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Your session expired. Please refresh the page.';
    } elseif ($rateLimiter->tooManyAttempts($rateKey, 5, 900)) {
        $errors[] = 'Too many registration attempts. Please try again in 15 minutes.';
    } else {
        $rateLimiter->hit($rateKey);

        if (!$captcha->verify(
            is_string($captchaResponse) ? $captchaResponse : null,
            $ip
        )) {
            $errors[] = 'Please complete the CAPTCHA verification.';
        } elseif (!Validator::username($username)) {
            $errors[] = 'Username must contain 3–24 letters, numbers or underscores.';
        } elseif (!Validator::email($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (!Validator::password($password)) {
            $errors[] = 'Password must be 8–128 characters and include uppercase, lowercase and a number.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        } elseif ($userModel->findByEmail($email)) {
            $errors[] = 'This email address is already registered.';
        } elseif ($userModel->findByUsername($username)) {
            $errors[] = 'This username is already taken.';
        } else {
            try {
                $userId = $userModel->create(
                    $username,
                    $email,
                    Security::hashPassword($password)
                );

                $token = $verification->createToken($userId);
                $verifyUrl = rtrim(APP_URL, '/') . '/verify.php?token=' . urlencode($token);

                $safeUsername = Security::escape($username);
                $safeVerifyUrl = Security::escape($verifyUrl);

                $html = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Verify your email</title>
                </head>
                <body style="margin:0;padding:40px 16px;background:#f3f4ef;font-family:Arial,sans-serif;color:#25291f;">
                    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
                        <div style="padding:30px;background:#68734b;text-align:center;color:#ffffff;">
                            <h1 style="margin:0;font-size:26px;">AuthDev</h1>
                            <p style="margin:10px 0 0;color:#e8ebdf;">Account verification</p>
                        </div>
                        <div style="padding:34px 30px;text-align:center;">
                            <h2 style="margin:0 0 16px;">Welcome, ' . $safeUsername . '</h2>
                            <p style="line-height:1.7;color:#62675b;">Confirm your email address to activate your AuthDev account.</p>
                            <a href="' . $safeVerifyUrl . '" style="display:inline-block;margin:20px 0;padding:14px 28px;background:#68734b;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Verify Email</a>
                            <p style="font-size:13px;color:#777d70;">This link expires in 30 minutes.</p>
                        </div>
                        <div style="padding:18px;text-align:center;background:#f7f8f4;color:#858a7c;font-size:12px;">AuthDev · Secure Authentication</div>
                    </div>
                </body>
                </html>';

                $sent = $mailer->send(
                    $email,
                    'Verify your AuthDev account',
                    $html,
                    'Verify your email: ' . $verifyUrl
                );

                if ($sent) {
                    $success = true;
                    $rateLimiter->clear($rateKey);
                    $_SESSION['_token'] = bin2hex(random_bytes(32));
                } else {
                    $errors[] = 'Your account was created, but the verification email could not be sent. Please contact support.';
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());

                if ($exception->getCode() === '23505') {
                    $errors[] = 'This username or email address is already registered.';
                } else {
                    $errors[] = 'Something went wrong. Please try again later.';
                }
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                $errors[] = 'Something went wrong. Please try again later.';
            }
        }
    }
}

$captchaConfig = require dirname(__DIR__) . '/config/captcha.php';
$siteKey = $captchaConfig['site_key'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#68734b">
    <title>Create Account | AuthDev</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 28px 16px;
            background: #f3f4ef;
            color: #25291f;
            font-family: Arial, sans-serif;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 36px;
            background: #fff;
            border: 1px solid #e6e8df;
            border-radius: 16px;
            box-shadow: 0 16px 45px rgba(35, 40, 25, .07);
        }

        .brand {
            margin-bottom: 28px;
            text-align: center;
        }

        .brand h1 {
            margin: 0;
            color: #68734b;
            font-size: 28px;
        }

        .brand p {
            margin: 9px 0 0;
            color: #777d70;
            font-size: 14px;
        }

        h2 {
            margin: 0 0 8px;
            font-size: 22px;
        }

        .subtitle {
            margin: 0 0 26px;
            color: #777d70;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 16px 0 8px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            height: 46px;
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

        .captcha {
            margin: 22px 0;
            overflow-x: auto;
        }

        button {
            width: 100%;
            height: 48px;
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
            margin: 0 0 18px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        .error {
            background: #fff0ee;
            color: #a33c32;
        }

        .success {
            background: #edf4e7;
            color: #45612e;
        }

        .footer {
            margin: 22px 0 0;
            text-align: center;
            color: #777d70;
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
        <div class="brand">
            <h1>AuthDev</h1>
            <p>Secure authentication system</p>
        </div>

        <h2>Create your account</h2>
        <p class="subtitle">Enter your details to get started.</p>

        <?php foreach ($errors as $error): ?>
            <div class="message error"><?= Security::escape($error) ?></div>
        <?php endforeach; ?>

        <?php if ($success): ?>
            <div class="message success">
                Registration Successful. Check your email to verify your account.
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <input
                    type="hidden"
                    name="_token"
                    value="<?= Security::escape(Security::token()) ?>"
                >

                <label for="username">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    minlength="3"
                    maxlength="24"
                    autocomplete="username"
                    required
                    value="<?= Security::escape($username) ?>"
                >

                <label for="email">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    required
                    value="<?= Security::escape($email) ?>"
                >

                <label for="password">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    minlength="8"
                    maxlength="128"
                    autocomplete="new-password"
                    required
                >

                <label for="confirm_password">Confirm password</label>
                <input
                    id="confirm_password"
                    name="confirm_password"
                    type="password"
                    minlength="8"
                    maxlength="128"
                    autocomplete="new-password"
                    required
                >

                <div class="captcha">
                    <?php if ($siteKey !== ''): ?>
                        <div class="g-recaptcha" data-sitekey="<?= Security::escape($siteKey) ?>"></div>
                    <?php else: ?>
                        <div class="message error">CAPTCHA is not configured.</div>
                    <?php endif; ?>
                </div>

                <button type="submit">Create Account</button>
            </form>
        <?php endif; ?>

        <p class="footer">
            Already have an account? <a href="login.php">Sign in</a>
        </p>
    </main>
</body>
</html>
