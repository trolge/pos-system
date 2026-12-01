<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth_helpers.php';

$pdo = db();
$currentUser = requireAuthenticatedUser($pdo);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireFormCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? null;
            $newPassword = $_POST['new_password'] ?? null;
            $confirmPassword = $_POST['confirm_password'] ?? null;
            if (!is_string($currentPassword) || $currentPassword === '' || strlen($currentPassword) > 200) {
                throw new InvalidArgumentException('Enter your current password.');
            }
            if (!is_string($newPassword) || strlen($newPassword) < 12 || strlen($newPassword) > 200) {
                throw new InvalidArgumentException('Choose a new password between 12 and 200 characters.');
            }
            if (!is_string($confirmPassword) || !hash_equals($newPassword, $confirmPassword)) {
                throw new InvalidArgumentException('The new passwords do not match.');
            }

            $passwordQuery = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $passwordQuery->execute([(int) $currentUser['id']]);
            $passwordHash = $passwordQuery->fetchColumn();
            if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
                throw new DomainException('Your current password is incorrect.');
            }

            $pdo->beginTransaction();
            try {
                $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $currentUser['id']]);
                $deleteTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                $deleteTokens->execute([(int) $currentUser['id']]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }

            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            setPageFlash('Your password has been changed.');
        } elseif ($action === 'create_clerk' || $action === 'update_email') {
            if ($currentUser['role'] !== 'admin') {
                http_response_code(403);
                exit('You do not have permission to manage user accounts.');
            }

            if ($action === 'create_clerk') {
                $username = trim((string) ($_POST['username'] ?? ''));
                $email = validatedEmail($_POST['email'] ?? null);
                $password = (string) ($_POST['password'] ?? '');
                if (!preg_match('/^[A-Za-z0-9_-]{3,32}$/', $username)) {
                    throw new InvalidArgumentException('Username must be 3–32 letters, numbers, underscores, or hyphens.');
                }
                if (strlen($password) < 12 || strlen($password) > 200) {
                    throw new InvalidArgumentException('Choose a password between 12 and 200 characters.');
                }

                $insert = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
                );
                $insert->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'clerk']);
                setPageFlash('Clerk account created.');
            } else {
                $userId = formInteger($_POST['user_id'] ?? null, 'User', 1, 4294967295);
                $email = validatedEmail($_POST['email'] ?? null);
                $update = $pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
                $update->execute([$email, $userId]);
                if ($update->rowCount() !== 1) {
                    $exists = $pdo->prepare('SELECT id FROM users WHERE id = ?');
                    $exists->execute([$userId]);
                    if (!$exists->fetchColumn()) {
                        throw new DomainException('User account not found.');
                    }
                }
                setPageFlash('Account email updated.');
            }
        } else {
            throw new InvalidArgumentException('Unknown user management action.');
        }
    } catch (InvalidArgumentException | DomainException $error) {
        setPageFlash($error->getMessage(), 'error');
    } catch (PDOException $error) {
        if (($error->errorInfo[0] ?? '') === '23000') {
            setPageFlash('That username or email address is already in use.', 'error');
        } else {
            error_log('User management request failed: ' . $error->getMessage());
            setPageFlash('The account could not be saved. Check the server logs.', 'error');
        }
    } catch (Throwable $error) {
        error_log('User management request failed: ' . $error->getMessage());
        setPageFlash('The account request could not be completed. Check the server logs.', 'error');
    }

    pageRedirect('users.php');
}

$users = [];
if ($currentUser['role'] === 'admin') {
    $users = $pdo->query(
        'SELECT id, username, email, role, created_at FROM users ORDER BY id ASC'
    )->fetchAll();
}
$flash = takePageFlash();
$currentPage = 'users';
