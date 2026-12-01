<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth_helpers.php';

$pdo = db();
if (authenticatedUser($pdo) !== null) {
    pageRedirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireFormCsrf();

    try {
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($adminCount === 0) {
            throw new DomainException('Registration is available after the administrator has completed setup.');
        }

        $usernameValue = $_POST['username'] ?? null;
        if (!is_string($usernameValue)) {
            throw new InvalidArgumentException('Enter a valid username.');
        }
        $username = trim($usernameValue);
        $email = validatedEmail($_POST['email'] ?? null);
        $password = $_POST['password'] ?? null;
        $confirmPassword = $_POST['confirm_password'] ?? null;

        if (!preg_match('/^[A-Za-z0-9_-]{3,32}$/', $username)) {
            throw new InvalidArgumentException('Username must be 3–32 letters, numbers, underscores, or hyphens.');
        }
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 200) {
            throw new InvalidArgumentException('Choose a password between 12 and 200 characters.');
        }
        if (!is_string($confirmPassword) || !hash_equals($password, $confirmPassword)) {
            throw new InvalidArgumentException('The passwords do not match.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'clerk']);

        $userQuery = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
        $userQuery->execute([(int) $pdo->lastInsertId()]);
        $user = $userQuery->fetch();
        if (!$user) {
            throw new RuntimeException('The new account could not be loaded.');
        }

        startUserSession($user);
        setPageFlash('Your clerk account has been created.');
        pageRedirect('index.php');
    } catch (InvalidArgumentException | DomainException $error) {
        setPageFlash($error->getMessage(), 'error');
    } catch (PDOException $error) {
        if (($error->errorInfo[0] ?? '') === '23000') {
            setPageFlash('That username or email address is already in use.', 'error');
        } else {
            error_log('Account registration failed: ' . $error->getMessage());
            setPageFlash('The account could not be created. Check the server logs.', 'error');
        }
    } catch (Throwable $error) {
        error_log('Account registration failed: ' . $error->getMessage());
        setPageFlash('The account could not be created. Check the server logs.', 'error');
    }

    pageRedirect('register.php');
}

$flash = takePageFlash();
