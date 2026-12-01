<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/forgot-password-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>Forgot password — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page-shell">
        <section class="auth-card">
            <p class="eyebrow">POS SYSTEM</p>
            <h1>Forgot password</h1>
            <p class="muted">Enter the email address linked to your account. If it is registered, we will send a reset link.</p>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <form class="stack-form" method="post" action="forgot-password.php">
                <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                <label>Email
                    <input name="email" type="email" autocomplete="email" maxlength="254" required>
                </label>
                <button class="button button-primary" type="submit">Send reset link</button>
            </form>
            <a class="text-button" href="index.php">Back to sign in</a>
        </section>
    </main>
</body>
</html>
