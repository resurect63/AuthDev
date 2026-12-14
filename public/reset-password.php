
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$error = '';
$success = false;

$token = $_GET['token'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'This password reset link is invalid or has expired.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if (!Security::verifyToken($_POST['_token'] ?? null)) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (!Validator::password($password)) {
            $error = 'Password must contain 8-128 characters, uppercase, lowercase and a number.';
        } elseif (!hash_equals($password, $confirmation)) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $success = $passwordReset->reset($token, $password);

                if (!$success) {
                    $error = 'This password reset link is invalid or has expired.';
                }
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                $error = 'Unable to reset your password right now.';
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
    <title>Reset Password | AuthDev</title>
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
            margin: 0 0 12px;
            font-size: 26px;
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

        button, .button {
            display: block;
            width: 100%;
            margin-top: 24px;
            padding: 14px;
            border: 0;
            border-radius: 10px;
            background: #647d35;
            color: #fff;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover, .button:hover {
            background: #52692b;
        }

        .message {
            margin: 20px 0;
            padding: 13px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.7;
        }

        .error {
            background: #faece9;
            color: #a64b3f;
        }

        .success {
            background: #edf4e5;
            color: #496d25;
        }

        .hint {
            margin-top: 10px;
            color: #8a907e;
            font-size: 12px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">AUTHDEV</div>

        <?php if ($success): ?>
            <h1>Password Updated</h1>
            <div class="message success">
                Your password has been successfully changed.
            </div>
            <a class="button" href="login.php">Continue to Login</a>

        <?php elseif ($error !== '' && !preg_match('/^[a-f0-9]{64}$/', (string) $token)): ?>
            <h1>Invalid Link</h1>
            <div class="message error">
                <?= Security::escape($error) ?>
            </div>
            <a class="button" href="forgot-password.php">Request New Link</a>

        <?php else: ?>
            <h1>Reset Password</h1>
            <p class="description">
                Create a new secure password for your AuthDev account.
            </p>

            <?php if ($error !== ''): ?>
                <div class="message error">
                    <?= Security::escape($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="reset-password.php?token=<?= urlencode($token) ?>">
                <input
                    type="hidden"
                    name="_token"
                    value="<?= Security::escape($csrfToken) ?>"
                >

                <label for="password">New Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="128"
                    required
                >

                <label for="password_confirmation">Confirm Password</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="128"
                    required
                >

                <p class="hint">
                    Use at least 8 characters, including uppercase, lowercase and a number.
                </p>

                <button type="submit">Update Password</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
