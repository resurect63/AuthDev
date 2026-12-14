
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if (!Auth::check()) {
    header('Location: login.php');
    exit;
}

if (!Auth::refreshActivity()) {
    Auth::logout();
    header('Location: login.php?expired=1');
    exit;
}

$user = Auth::user();

if ($user === null) {
    Auth::logout();
    header('Location: login.php');
    exit;
}

$username = Security::escape((string) $user['username']);
$email = Security::escape((string) $user['email']);
$role = Security::escape(ucfirst((string) $user['role']));
$createdAt = date(
    'M d, Y',
    strtotime((string) $user['created_at'])
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#68734b">
    <title>Authenticated | AuthDev</title>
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
            max-width: 470px;
            padding: 36px;
            background: #fff;
            border: 1px solid #e6e8df;
            border-radius: 16px;
            box-shadow: 0 16px 45px rgba(35, 40, 25, .07);
        }

        .brand {
            margin-bottom: 32px;
            text-align: center;
            color: #68734b;
            font-size: 26px;
            font-weight: 700;
        }

        .status {
            width: 62px;
            height: 62px;
            margin: 0 auto 20px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #edf4e7;
            color: #58743c;
            font-size: 30px;
        }

        h1 {
            margin: 0;
            text-align: center;
            font-size: 23px;
        }

        .subtitle {
            margin: 12px 0 28px;
            color: #777d70;
            text-align: center;
            font-size: 14px;
            line-height: 1.6;
        }

        .details {
            padding: 18px;
            border: 1px solid #e8eadf;
            border-radius: 10px;
            background: #fafbf8;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #e8eadf;
            font-size: 13px;
        }

        .item:last-child {
            border-bottom: 0;
        }

        .item span:first-child {
            color: #777d70;
        }

        .item span:last-child {
            max-width: 65%;
            overflow-wrap: anywhere;
            text-align: right;
            font-weight: 600;
        }

        .verified {
            color: #58743c;
        }

        button {
            width: 100%;
            height: 48px;
            margin-top: 24px;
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

        .footer {
            margin: 22px 0 0;
            color: #929687;
            text-align: center;
            font-size: 12px;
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

        <div class="status">✓</div>

        <h1>Login Successful</h1>

        <p class="subtitle">
            Your identity has been verified. You are securely authenticated.
        </p>

        <section class="details">
            <div class="item">
                <span>Username</span>
                <span><?= $username ?></span>
            </div>

            <div class="item">
                <span>Email</span>
                <span><?= $email ?></span>
            </div>

            <div class="item">
                <span>Account Role</span>
                <span><?= $role ?></span>
            </div>

            <div class="item">
                <span>Email Status</span>
                <span class="verified">Verified</span>
            </div>

            <div class="item">
                <span>Member Since</span>
                <span><?= Security::escape($createdAt) ?></span>
            </div>
        </section>

        <form method="POST" action="logout.php">
            <input
                type="hidden"
                name="_token"
                value="<?= Security::escape(Security::token()) ?>"
            >
            <button type="submit">Sign Out</button>
        </form>

        <p class="footer">AuthDev · Secure Authentication System</p>
    </main>
</body>
</html>
