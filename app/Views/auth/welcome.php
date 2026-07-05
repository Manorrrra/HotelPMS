<?php
require_once __DIR__ . '/../../../config/Database.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lumière PMS — Welcome</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        :root {
            --gold: #C5A059;
            --gold-light: #D4B87A;
            --deep: #000000;
            --panel: #111111;
            --border: #2a2a2a;
            --text: #E8DCC4;
            --muted: #A89878;
        }

        html,
        body {
            height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: var(--deep);
            color: var(--text)
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh
        }

        .wrap {
            text-align: center;
            max-width: 500px;
            width: 100%;
            padding: 40px 20px
        }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 42px;
            font-weight: 300;
            letter-spacing: 8px;
            color: var(--gold);
            margin-bottom: 8px
        }

        .brand-sub {
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 60px
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 50px
        }

        .divider-line {
            flex: 1;
            height: 1px;
            background: var(--border)
        }

        .divider-diamond {
            width: 6px;
            height: 6px;
            background: var(--gold);
            transform: rotate(45deg)
        }

        h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 300;
            margin-bottom: 40px;
            color: var(--text)
        }

        .options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px
        }

        .option-card {
            background: var(--panel);
            border: 1px solid var(--border);
            padding: 40px 20px;
            cursor: pointer;
            transition: all .3s;
            text-decoration: none;
            color: var(--text);
            display: block
        }

        .option-card:hover {
            border-color: var(--gold);
            transform: translateY(-4px)
        }

        .option-icon {
            font-size: 36px;
            margin-bottom: 16px
        }

        .option-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 300;
            color: var(--gold);
            margin-bottom: 8px
        }

        .option-sub {
            font-size: 12px;
            color: var(--muted);
            letter-spacing: 1px
        }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="brand">LUMIÈRE</div>
        <div class="brand-sub">Boutique Hotel PMS</div>
        <div class="divider">
            <div class="divider-line"></div>
            <div class="divider-diamond"></div>
            <div class="divider-line"></div>
        </div>
        <h2>How may we serve you today?</h2>
        <div class="options">
            <a href="index.php?url=guest-login" class="option-card">
                <div class="option-icon">◈</div>
                <div class="option-title">Guest Portal</div>
                <div class="option-sub">Login or create an account</div>
            </a>
            <a href="index.php?url=login" class="option-card">
                <div class="option-icon">◉</div>
                <div class="option-title">Staff Login</div>
                <div class="option-sub">Enter username and password</div>
            </a>
        </div>
    </div>
</body>

</html>