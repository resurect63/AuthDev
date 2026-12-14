<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

require_once AUTHDEV_BASE . '/app/Verification.php';
require_once AUTHDEV_BASE . '/app/Mailer.php';

if (file_exists(AUTHDEV_BASE . '/vendor/autoload.php')) {
    require_once AUTHDEV_BASE . '/vendor/autoload.php';
}

Auth::requireGuest();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $token = $_POST['_token'] ?? '';

    if (!Security::verifyToken($token)) {
        $error = 'Your session has expired. Please try again.';
    } elseif (!Validator::username($username)) {
        $error = 'Username must be 3–24 characters and contain only letters, numbers or underscores.';
    } elseif (!Validator::email($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (!Validator::password($password)) {
        $error = 'Password must contain at least 8 characters, including uppercase, lowercase and a number.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif ($userModel->findByEmail($email)) {
        $error = 'An account with this email already exists.';
    } elseif ($userModel->findByUsername($username)) {
        $error = 'This username is already taken.';
    } else {
        try {
            $userId = $userModel->create(
                $username,
                $email,
                Security::hashPassword($password)
            );

            $verification = new Verification($db);
            $mailer = new Mailer();

            $verificationToken = $verification->createToken($userId);

            $verificationUrl = rtrim(APP_URL, '/')
                . '/verify.php?token='
                . urlencode($verificationToken);

            $emailSent = $mailer->send(
                $email,
                'Verify your AuthDev account',
                '<h2>Welcome to AuthDev</h2>
                 <p>Verify your email address using the link below.</p>
                 <p><a href="' . htmlspecialchars($verificationUrl, ENT_QUOTES, 'UTF-8') . '">Verify Email</a></p>
                 <p>This link expires in 30 minutes.</p>'
            );

            if ($emailSent) {
                $success = 'Your account has been created. Please check your email to verify your account.';
            } else {
                $error = 'Your account was created, but the verification email could not be sent. Please contact support.';
            }
        } catch (Throwable $exception) {
            $error = 'Registration could not be completed. Please try again later.';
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
    <title>Create Account | AuthDev</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f5f6f1;
            color: #24291f;
            font-family: Arial, sans-serif;
        }

        .auth-container {
            width: 100%;
            max-width: 440px;
            padding: 40px;
            background: #fff;
            border: 1px solid #e8eadf;
            border-radius: 18px;
            box-shadow: 0 16px 50px rgba(48, 57, 34, .07);
        }

        .brand {
            margin-bottom: 30px;
            color: #68734b;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        h1 {
            margin-bottom: 9px;
            font-size: 27px;
        }

        .subtitle {
            margin-bottom: 27px;
            color: #85897c;
            font-size: 14px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            height: 47px;
            margin-bottom: 19px;
            padding: 0 14px;
            border: 1px solid #e1e4d8;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #788657;
            box-shadow: 0 0 0 3px rgba(120, 134, 87, .12);
        }

        button {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 9px;
            background: #68734b;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #58623e;
        }

        .message {
            margin-bottom: 20px;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
        }

        .error {
            border: 1px solid #ead4d0;
            background: #fff5f3;
            color: #a33d32;
        }

        .success {
            border: 1px solid #dce5ca;
            background: #f2f6e9;
            color: #52623a;
        }

        .footer {
            margin-top: 25px;
            color: #85897c;
            text-align: center;
            font-size: 13px;
        }

        .footer a {
            color: #68734b;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <main class="auth-container">
        <div class="brand">AuthDev</div>

        <h1>Create your account</h1>
        <p class="subtitle">Join AuthDev and get started.</p>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= Security::escape($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="message success">
                <?= Security::escape($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input
                type="hidden"
                name="_token"
                value="<?= Security::escape(Security::token()) ?>"
            >

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Choose a username"
                minlength="3"
                maxlength="24"
                autocomplete="username"
                required
            >

            <label for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="name@example.com"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Create a password"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Repeat your password"
                autocomplete="new-password"
                required
            >

            <button type="submit">Create Account</button>
        </form>

        <div class="footer">
            Already have an account?
            <a href="login.php">Sign In</a>
        </div>
    </main>

</body>
</html>
