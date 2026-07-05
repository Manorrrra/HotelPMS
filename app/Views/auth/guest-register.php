<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lumière — Guest Register</title>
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

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--deep);
            color: var(--text);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 40px 20px
        }

        .wrap {
            width: 100%;
            max-width: 420px
        }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 300;
            letter-spacing: 6px;
            color: var(--gold);
            margin-bottom: 4px
        }

        .brand-sub {
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 40px
        }

        h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 300;
            margin-bottom: 30px
        }

        .field {
            margin-bottom: 18px
        }

        label {
            display: block;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px
        }

        input,
        select {
            width: 100%;
            padding: 14px 16px;
            background: rgba(255, 255, 255, .04);
            border: 1px solid var(--border);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            outline: none;
            transition: border-color .2s;
            border-radius: 2px
        }

        input:focus,
        select:focus {
            border-color: var(--gold)
        }

        input::placeholder {
            color: var(--muted)
        }

        select option {
            background: var(--panel)
        }

        .btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--gold), #E8C97A, var(--gold));
            border: none;
            color: #0A0A0F;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 3px;
            text-transform: uppercase;
            cursor: pointer;
            border-radius: 2px;
            margin-top: 8px
        }

        .login-link {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: var(--muted)
        }

        .login-link a {
            color: var(--gold);
            text-decoration: none
        }

        .back-link {
            text-align: center;
            margin-top: 16px;
            font-size: 12px
        }

        .back-link a {
            color: var(--muted);
            text-decoration: none
        }

        .error {
            background: rgba(220, 60, 60, .1);
            border: 1px solid rgba(220, 60, 60, .3);
            color: #E87070;
            font-size: 12px;
            padding: 12px;
            margin-bottom: 16px;
            border-radius: 2px
        }

        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px
        }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="brand">LUMIÈRE</div>
        <div class="brand-sub">Guest Portal</div>
        <h2>Create Account</h2>

        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php?url=guest-register">
            <div class="row">
                <div class="field">
                    <label>First Name</label>
                    <input type="text" name="first_name" placeholder="John" required>
                </div>
                <div class="field">
                    <label>Last Name</label>
                    <input type="text" name="last_name" placeholder="Doe" required>
                </div>
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" placeholder="your@email.com" required>
            </div>
            <div class="field">
                <label>Phone</label>
                <input type="text" name="phone" placeholder="+20 100 000 0000">
            </div>
            <div class="field">
                <label>Nationality</label>
                <input type="text" name="nationality" placeholder="Egyptian">
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <div class="field">
                <label>Confirm Password</label>
                <input type="password" name="password_confirm" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn">Create Account</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="index.php?url=guest-login">Sign in</a>
        </div>
        <div class="back-link">
            <a href="index.php">← Back</a>
        </div>
    </div>
</body>

</html>