<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$errors = [];
$success = Auth::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$success) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['_token'] ?? null;
    $captchaResponse = $_POST['g-recaptcha-response'] ?? null;

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $loginKey = 'login:' . $ip . ':' . strtolower($email);

    if (!Security::verifyToken($csrfToken)) {
        $errors[] = 'Your session expired. Please refresh the page.';
    } elseif (!$captcha->verify(
        is_string($captchaResponse) ? $captchaResponse : null,
        $ip
    )) {
        $errors[] = 'Please complete the CAPTCHA verification.';
    } elseif (!Validator::email($email)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif ($rateLimiter->tooManyAttempts($loginKey, 5, 900)) {
        $errors[] = 'Too many login attempts. Please try again in 15 minutes.';
    } else {
        $rateLimiter->hit($loginKey);

        $user = $userModel->findByEmail($email);

        if (!$user || !Security::verifyPassword($password, $user['password'])) {
            $errors[] = 'Invalid email address or password.';
        } elseif (!(bool) $user['email_verified']) {
            $errors[] = 'Please verify your email address before signing in.';
        } else {
            $rateLimiter->clear($loginKey);
            Auth::login((int) $user['id']);
            $_SESSION['_token'] = bin2hex(random_bytes(32));
            $success = true;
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
    <title>Sign In | AuthDev</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        * { box-sizing: border-box; }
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
            max-width: 430px;
            padding: 36px;
            background: #fff;
            border: 1px solid #e6e8df;
            border-radius: 16px;
            box-shadow: 0 16px 45px rgba(35, 40, 25, .07);
        }
        .brand { margin-bottom: 30px; text-align: center; }
        .brand h1 { margin: 0; color: #68734b; font-size: 28px; }
        .brand p { margin: 9px 0 0; color: #777d70; font-size: 14px; }
        h2 { margin: 0 0 8px; font-size: 22px; }
        .subtitle { margin: 0 0 26px; color: #777d70; font-size: 14px; }
        label { display: block; margin: 17px 0 8px; font-size: 13px; font-weight: 600; }
        input {
            width: 100%;
            height: 46px;
            padding: 0 13px;
            border: 1px solid #dfe2d7;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
        }
        input:focus { border-color: #68734b; box-shadow: 0 0 0 3px rgba(104,115,75,.12); }
        .forgot { display: block; margin-top: 12px; text-align: right; font-size: 13px; }
        .captcha { margin: 22px 0; overflow-x: auto; }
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
        button:hover { background: #58633d; }
        .message {
            margin: 0 0 18px;
            padding: 13px 14px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }
        .error { background: #fff0ee; color: #a33c32; }
        .success { background: #edf4e7; color: #45612e; }
        .footer { margin: 24px 0 0; text-align: center; color: #777d70; font-size: 13px; }
        a { color: #68734b; text-decoration: none; font-weight: 600; }
        @media (max-width: 480px) { .card { padding: 26px 20px; } }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">
            <h1>AuthDev</h1>
            <p>Secure authentication system</p>
        </div>

        <?php if ($success): ?>
            <h2>Login Successful</h2>
            <div class="message success">
                You are now securely signed in to AuthDev.
            </div>
            <p class="footer"><a href="logout.php">Sign out</a></p>
        <?php else: ?>
            <h2>Welcome back</h2>
            <p class="subtitle">Sign in to continue.</p>

            <?php foreach ($errors as $error): ?>
                <div class="message error"><?= Security::escape($error) ?></div>
            <?php endforeach; ?>

            <form method="POST" action="">
                <input type="hidden" name="_token" value="<?= Security::escape(Security::token()) ?>">

                <label for="email">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    required
                    value="<?= Security::escape($_POST['email'] ?? '') ?>"
                >

                <label for="password">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >

                <a class="forgot" href="forgot-password.php">Forgot password?</a>

                <div class="captcha">
                    <?php if ($siteKey !== ''): ?>
                        <div class="g-recaptcha" data-sitekey="<?= Security::escape($siteKey) ?>"></div>
                    <?php else: ?>
                        <div class="message error">CAPTCHA is not configured.</div>
                    <?php endif; ?>
                </div>

                <button type="submit">Sign In</button>
            </form>

            <p class="footer">
                Don't have an account? <a href="register.php">Create account</a>
            </p>
        <?php endif; ?>
    </main>
</body>
</html>
