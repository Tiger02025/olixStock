<?php
require 'config.php';

// Check session timeout (30 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$auth_password_hash = '$2y$10$BvCX7KJA3GjCfO8i6Q5VDesgMyZA/nMKXKpMXVUV6RT/E8Cv5RjpO';

$is_authenticated = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;

if (!$is_authenticated) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if (password_verify($_POST['password'], $auth_password_hash)) {
            $_SESSION['authenticated'] = true;
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = 'Invalid password';
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Password Required - OLIX STOCK</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <nav class="navbar">
            <h1>OLIX STOCK</h1>
        </nav>
        <div class="container">
            <div class="card" style="max-width: 400px; margin: 2rem auto;">
                <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Enter Password</h2>
                <?php if (isset($error)): ?>
                    <div class="flash flash-error"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary">Login</button>
                </form>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const flash = document.querySelector('.flash');
                if (flash) flash.remove();
            }, 3000);
        </script>
    </body>
    </html>
    <?php
    exit;
}