<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

Auth::requireGuest();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['_token'] ?? '';

    if (!Security::verifyToken($token)) {
        $error = 'Your session has expired. Please try again.';
    } elseif (!Validator::email($email) || $password === '') {
        $error = 'Invalid email or password.';
    } else {
        $account = $userModel->findByEmail($email);

        if (!$account || !Security::verifyPassword($password, $account['password'])) {
            $error = 'Invalid email or password.';
        } elseif (!$account['email_verified']) {
            $error = 'Please verify your email address first.';
        } else {
            Auth::login((int) $account['id']);

            header('Location: dashboard.php');
            exit;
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
    <title>Sign In | AuthDev</title>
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
            max-width: 420px;
            padding: 42px;
            background: #ffffff;
            border: 1px solid #e8eadf;
            border-radius: 18px;
            box-shadow: 0 16px 50px rgba(48, 57, 34, 0.07);
        }

        .brand {
            margin-bottom: 34px;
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
            margin-bottom: 30px;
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
            height: 48px;
            margin-bottom: 21px;
            padding: 0 14px;
            border: 1px solid #e1e4d8;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #788657;
            box-shadow: 0 0 0 3px rgba(120, 134, 87, 0.12);
        }

        .forgot {
            display: block;
            margin: -7px 0 22px;
            color: #68734b;
            text-align: right;
            text-decoration: none;
            font-size: 13px;
        }

        button {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 9px;
            background: #68734b;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #58623e;
        }

        .error {
            margin-bottom: 20px;
            padding: 12px;
            border: 1px solid #ead4d0;
            border-radius: 8px;
            background: #fff5f3;
            color: #a33d32;
            font-size: 13px;
            line-height: 1.5;
        }

        .footer {
            margin-top: 26px;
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

        <h1>Welcome back</h1>
        <p class="subtitle">Sign in to your AuthDev account.</p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= Security::escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input
                type="hidden"
                name="_token"
                value="<?= Security::escape(Security::token()) ?>"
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
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <a class="forgot" href="forgot-password.php">
                Forgot password?
            </a>

            <button type="submit">Sign In</button>
        </form>

        <div class="footer">
            Don't have an account?
            <a href="register.php">Create account</a>
        </div>
    </main>

</body>
</html>
