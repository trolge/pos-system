<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/register-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>Create account — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page-shell">
        <section class="auth-card">
            <p class="eyebrow">POS SYSTEM</p>
            <h1>Create account</h1>
            <p class="muted">New accounts are clerks and can use the point of sale only.</p>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <form class="stack-form" method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                <label>Username
                    <input name="username" autocomplete="username" minlength="3" maxlength="32" required>
                </label>
                <label>Email
                    <input name="email" type="email" autocomplete="email" maxlength="254" required>
                </label>
                <label>Password
                    <input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                </label>
                <label>Confirm password
                    <input name="confirm_password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                </label>
                <button class="button button-primary" type="submit">Create account</button>
            </form>
            <a class="text-button" href="index.php">Back to sign in</a>
        </section>
    </main>
</body>
</html>
