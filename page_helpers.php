<?php
declare(strict_types=1);

function pageEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pageMoney(mixed $amount): string
{
    return 'Rp' . number_format((int) $amount, 0, ',', '.');
}

function setPageFlash(string $message, string $type = 'success'): void
{
    $_SESSION['page_flash'] = ['message' => $message, 'type' => $type];
}

function takePageFlash(): ?array
{
    $flash = $_SESSION['page_flash'] ?? null;
    unset($_SESSION['page_flash']);
    return is_array($flash) ? $flash : null;
}

function requireFormCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Your form session expired. Go back, refresh the page, and try again.');
    }
}

function formInteger(mixed $value, string $label, int $minimum, int $maximum): int
{
    if ((!is_string($value) && !is_int($value))
        || !preg_match('/^[0-9]+$/', (string) $value)
        || (float) $value > $maximum
    ) {
        throw new InvalidArgumentException("{$label} must be a whole number between {$minimum} and {$maximum}.");
    }

    $number = (int) $value;
    if ($number < $minimum || $number > $maximum) {
        throw new InvalidArgumentException("{$label} must be a whole number between {$minimum} and {$maximum}.");
    }

    return $number;
}

function pageRedirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}
