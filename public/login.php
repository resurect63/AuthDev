
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if (Auth::check()) {
    if (Auth::refreshActivity()) {
        header('Location: index.php');
        exit;
    }

    Auth::logout();
}

$error = '';
$email = '';

$rateKey = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!Security::verifyToken($_POST['_token'] ?? null)) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } elseif ($rateLimiter->tooManyAttempts($rateKey, 5, 900)) {
        $error = 'Too many login attempts. Please try again in 15 minutes.';
    } elseif (!Validator::email($email) || $password === '') {
        $rateLimiter->hit($rateKey);
        $error = 'Invalid email or password.';
    } elseif (!$captcha->verify(
        $_POST['g-recaptcha-response'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null
    )) {
        $error = 'Please complete the security verification.';
    } else {
        try {
            $user = $userModel->findByEmail($email);

            if (
                !$user ||
                !Security::verifyPassword($password, (string) $user['password'])
            ) {
                $rateLimiter->hit($rateKey);
                $error = 'Invalid email or password.';
            } elseif (!(bool) $user['email_verified']) {
                $error = 'Please verify your email address before signing in.';
            } else {
                Auth::login((int) $user['id']);
                $rateLimiter->clear($rateKey);

                header('Location: index.php');
                exit;
            }
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = 'Unable to sign in right now. Please try again later.';
        }
    }
}

$csrfToken = Security::token();
$captchaConfig = require dirname(__DIR__) . '/config/captcha.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f6ef">
    <title>Login | AuthDev</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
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
            background: #fff;
            border: 1px solid #e6e9dc;
            border-radius: 20px;
            box-shadow: 0 16px 45px rgba(40, 48, 25, .07);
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
            font-size: 27px;
        }

        .description {
            margin: 0 0 28px;
            color: #777d6b;
            font-size: 14px;
            line-height: 1.8;
        }

        label {
            display: block;
            margin: 18px 0 9px;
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
        }

        input:focus {
            border-color: #829b51;
        }

        .captcha {
            margin-top: 22px;
            overflow: hidden;
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 14px;
            border: 0;
            border-radius: 10px;
            background: #647d35;
            color: #fff;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #52692b;
        }

        .error {
            margin-bottom: 20px;
            padding: 13px;
            border-radius: 9px;
            background: #faece9;
            color: #a64b3f;
            font-size: 13px;
            line-height: 1.7;
        }

        .links {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
        }

        .links a {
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

        <h1>Welcome Back</h1>
        <p class="description">
            Sign in to continue to your account.
        </p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= Security::escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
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
                value="<?= Security::escape($email) ?>"
                placeholder="you@example.com"
                autocomplete="email"
                maxlength="255"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <div class="captcha">
                <div
                    class="g-recaptcha"
                    data-sitekey="<?= Security::escape($captchaConfig['site_key']) ?>"
                ></div>
            </div>

            <button type="submit">Sign In</button>
        </form>

        <div class="links">
            <a href="forgot-password.php">Forgot Password?</a>
            <a href="register.php">Create Account</a>
        </div>
    </main>
</body>
</html>
