
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if (Auth::check()) {
    $user = Auth::user();

    if ($user !== null) {
        $username = Security::escape((string) $user['username']);
    } else {
        $username = 'User';
    }
} else {
    header('Location: login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f6ef">
    <title>Login Successful | AuthDev</title>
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
            padding: 40px;
            text-align: center;
            background: #fff;
            border: 1px solid #e6e9dc;
            border-radius: 20px;
            box-shadow: 0 16px 45px rgba(40, 48, 25, .07);
        }

        .icon {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            border-radius: 19px;
            background: #edf4e5;
            color: #496d25;
            font-size: 30px;
            font-weight: bold;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 26px;
        }

        p {
            color: #777d6b;
            font-size: 14px;
            line-height: 1.8;
        }

        .username {
            color: #647d35;
            font-weight: bold;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: 0;
            border-radius: 10px;
            background: #647d35;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #52692b;
        }

        .brand {
            margin-top: 26px;
            color: #a0a58f;
            font-size: 12px;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="icon">✓</div>

        <h1>Login Successful</h1>

        <p>
            Welcome back,
            <span class="username"><?= $username ?></span>.
            Your AuthDev session is active.
        </p>

        <form method="POST" action="logout.php">
            <input
                type="hidden"
                name="_token"
                value="<?= Security::escape(Security::token()) ?>"
            >
            <button type="submit">Sign Out</button>
        </form>

        <div class="brand">AUTHDEV</div>
    </main>
</body>
</html>
