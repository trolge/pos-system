<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/users-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title><?= $currentUser['role'] === 'admin' ? 'User accounts' : 'Account settings' ?> — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <p class="eyebrow"><?= $currentUser['role'] === 'admin' ? 'ACCESS MANAGEMENT' : 'ACCOUNT SETTINGS' ?></p>
                    <h1><?= $currentUser['role'] === 'admin' ? 'User accounts' : 'Account settings' ?></h1>
                    <p class="page-description"><?= $currentUser['role'] === 'admin' ? 'Manage store access and your account security.' : 'Update your account password.' ?></p>
                </div>
            </header>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <section class="panel account-security-panel">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">ACCOUNT SECURITY</p>
                        <h2>Change your password</h2>
                    </div>
                </div>
                <form class="stack-form password-change-form" method="post" action="users.php">
                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                    <input type="hidden" name="action" value="change_password">
                    <label>Current password
                        <input name="current_password" type="password" autocomplete="current-password" required>
                    </label>
                    <label>New password
                        <input name="new_password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                    </label>
                    <label>Confirm new password
                        <input name="confirm_password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                    </label>
                    <button class="button button-primary" type="submit">Change password</button>
                </form>
            </section>
            <?php if ($currentUser['role'] === 'admin'): ?>
                <section class="catalog-page-grid user-management-grid">
                    <section class="panel">
                        <div class="section-heading">
                            <div>
                                <p class="eyebrow">NEW ACCOUNT</p>
                                <h2>Create clerk</h2>
                            </div>
                        </div>
                        <p class="page-description">Clerks can use checkout only. Give the clerk their sign-in details securely.</p>
                        <form class="stack-form" method="post" action="users.php">
                            <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                            <input type="hidden" name="action" value="create_clerk">
                            <label>Username
                                <input name="username" autocomplete="off" minlength="3" maxlength="32" required>
                            </label>
                            <label>Email
                                <input name="email" type="email" autocomplete="off" maxlength="254" required>
                            </label>
                            <label>Temporary password
                                <input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required>
                            </label>
                            <button class="button button-primary" type="submit">Create clerk account</button>
                        </form>
                    </section>
                    <section class="panel">
                        <div class="section-heading">
                            <div>
                                <p class="eyebrow">STORE ACCESS</p>
                                <h2>Accounts</h2>
                            </div>
                            <span class="count-pill"><?= count($users) ?> <?= count($users) === 1 ? 'account' : 'accounts' ?></span>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Username</th><th>Role</th><th>Email for reset</th><th>Password reset</th></tr></thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="table-product"><?= pageEscape($user['username']) ?></td>
                                            <td><?= pageEscape(ucfirst($user['role'])) ?></td>
                                            <td>
                                                <form class="email-edit-form" method="post" action="users.php">
                                                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="update_email">
                                                    <input type="hidden" name="user_id" value="<?= pageEscape($user['id']) ?>">
                                                    <input name="email" type="email" maxlength="254" value="<?= pageEscape($user['email'] ?? '') ?>" required aria-label="Reset email for <?= pageEscape($user['username']) ?>">
                                                    <button class="text-button" type="submit">Save email</button>
                                                </form>
                                            </td>
                                            <td><?= $user['email'] === null ? 'Not configured' : 'Email configured' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </section>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
