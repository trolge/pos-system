<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth_helpers.php';
require_once __DIR__ . '/../mailer.php';

$pdo = db();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireFormCsrf();

    try {
        $email = validatedEmail($_POST['email'] ?? null);
        $userQuery = $pdo->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
        $userQuery->execute([$email]);
        $user = $userQuery->fetch();
        if ($user) {
            $recentRequest = $pdo->prepare(
                'SELECT id FROM password_reset_tokens
                 WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
                 LIMIT 1'
            );
            $recentRequest->execute([(int) $user['id']]);
            if (!$recentRequest->fetchColumn()) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                $pdo->beginTransaction();
                try {
                    $deleteOld = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                    $deleteOld->execute([(int) $user['id']]);
                    $insert = $pdo->prepare(
                        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))'
                    );
                    $insert->execute([(int) $user['id'], $tokenHash]);
                    $pdo->commit();
                } catch (Throwable $error) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $error;
                }

                try {
                    sendPasswordResetEmail($user['email'], passwordResetUrl($token));
                } catch (Throwable $error) {
                    error_log('Password reset email failed: ' . $error->getMessage());
                }
            }
        }

        setPageFlash('If an account exists for that email, password reset instructions have been sent.');
    } catch (InvalidArgumentException $error) {
        setPageFlash($error->getMessage(), 'error');
    } catch (Throwable $error) {
        error_log('Password reset request failed: ' . $error->getMessage());
        setPageFlash('If an account exists for that email, password reset instructions have been sent.');
    }

    pageRedirect('forgot-password.php');
}

$flash = takePageFlash();
