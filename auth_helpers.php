<?php
declare(strict_types=1);

function authenticatedUser(PDO $pdo): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        return null;
    }

    $query = $pdo->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
    $query->execute([$userId]);
    $user = $query->fetch();
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
        return null;
    }

    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    return $user;
}

function requireAuthenticatedUser(PDO $pdo): array
{
    $user = authenticatedUser($pdo);
    if ($user === null) {
        pageRedirect('index.php');
    }

    return $user;
}

function requireAdmin(PDO $pdo): array
{
    $user = requireAuthenticatedUser($pdo);
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }

    return $user;
}

function startUserSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset(
        $_SESSION['owner_id'],
        $_SESSION['pos_cart'],
        $_SESSION['pos_discounts'],
        $_SESSION['pos_discount_type'],
        $_SESSION['pos_discount_value'],
        $_SESSION['cash_received_preview']
    );
    $_SESSION['pos_cart'] = [];
}

function clearUserSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

function validatedEmail(mixed $value): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    $email = trim($value);
    if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    return $email;
}
