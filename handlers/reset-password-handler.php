<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$pdo = db();
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$token = $requestMethod === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$token = is_string($token) ? $token : '';
$tokenHash = preg_match('/^[a-f0-9]{64}$/', $token) ? hash('sha256', $token) : '';
$tokenValid = false;

if ($tokenHash !== '') {
    $query = $pdo->prepare(
        'SELECT id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW()'
    );
    $query->execute([$tokenHash]);
    $tokenValid = (bool) $query->fetchColumn();
}

if ($requestMethod === 'POST') {
    requireFormCsrf();
    $redirect = 'reset-password.php?token=' . rawurlencode($token);

    try {
        if (!$tokenValid || $tokenHash === '') {
            throw new DomainException('This reset link is invalid or has expired.');
        }

        $password = $_POST['password'] ?? null;
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 200) {
            throw new InvalidArgumentException('Choose a password between 12 and 200 characters.');
        }

        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare(
                'SELECT user_id FROM password_reset_tokens
                 WHERE token_hash = ? AND expires_at > NOW() FOR UPDATE'
            );
            $query->execute([$tokenHash]);
            $userId = $query->fetchColumn();
            if ($userId === false) {
                throw new DomainException('This reset link is invalid or has expired.');
            }

            $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $userId]);
            $deleteTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
            $deleteTokens->execute([(int) $userId]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        setPageFlash('Your password has been reset. Sign in with your new password.');
        pageRedirect('index.php');
    } catch (InvalidArgumentException | DomainException $error) {
        setPageFlash($error->getMessage(), 'error');
        pageRedirect($redirect);
    } catch (Throwable $error) {
        error_log('Password reset failed: ' . $error->getMessage());
        setPageFlash('The password could not be reset. Check the server logs.', 'error');
        pageRedirect($redirect);
    }
}

$flash = takePageFlash();
