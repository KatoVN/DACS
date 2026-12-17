<?php
declare(strict_types=1);

/** Escape du lieu truoc khi hien thi trong HTML de han che XSS. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tao URL noi bo tu APP_BASE_URL. */
function url(string $path = ''): string
{
    $base = APP_BASE_URL;
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $path;
}

/** Chuyen huong den mot duong dan noi bo. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Tao CSRF token cho form trong session hien tai. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/** Kiem tra CSRF token gui tu form POST. */
function verify_csrf_token(?string $token): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';

    return is_string($token)
        && is_string($sessionToken)
        && $token !== ''
        && hash_equals($sessionToken, $token);
}

/** Luu mot thong bao tam trong session. */
function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/** Lay va xoa thong bao tam. */
function get_flash(): ?array
{
    $flash = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);

    return is_array($flash) ? $flash : null;
}

/** Dem ky tu UTF-8, co fallback neu PHP chua bat extension mbstring. */
function text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}

/** Dinh dang gia tien VND. */
function format_vnd(mixed $amount): string
{
    return number_format((float) $amount, 0, ',', '.') . 'đ';
}

/**
 * Tao src anh an toan. Anh Pexels tu database chi cho phep host images.pexels.com;
 * anh noi bo duoc quy doi sang URL theo APP_BASE_URL.
 */
function food_image_src(?string $image): string
{
    $fallback = url('assets/images/food-placeholder.svg');
    $image = trim((string) $image);

    if ($image === '') {
        return $fallback;
    }

    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $parts = parse_url($image);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme === 'https' && $host === 'images.pexels.com') {
            return $image;
        }

        return $fallback;
    }

    // Chi cho phep duong dan anh nam trong assets/images hoac uploads.
    $localPath = ltrim($image, '/');
    if (str_contains($localPath, '..') || !preg_match('#^(assets/images|uploads)/[a-zA-Z0-9._/-]+$#', $localPath)) {
        return $fallback;
    }

    return url($localPath);
}
