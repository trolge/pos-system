<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/reset-password-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>Reset password — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page-shell">
        <section class="auth-card">
            <p class="eyebrow">POS SYSTEM</p>
            <h1>Reset password</h1>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <?php if (!$tokenValid): ?>
                <p class="muted">This reset link is invalid or has expired. Request a new one to continue.</p>
                <a class="button button-primary" href="forgot-password.php">Request a new link</a>
            <?php else: ?>
                <p class="muted">Choose a strong password that is at least 12 characters long.</p>
                <form class="stack-form" method="post" action="reset-password.php">
                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                    <input type="hidden" name="token" value="<?= pageEscape($token) ?>">
                    <label>New password
                        <input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                    </label>
                    <button class="button button-primary" type="submit">Set new password</button>
                </form>
            <?php endif; ?>
            <a class="text-button" href="index.php">Back to sign in</a>
        </section>
    </main>
</body>
</html>
