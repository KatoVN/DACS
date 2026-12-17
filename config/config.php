<?php
declare(strict_types=1);

/**
 * Cau hinh chung FoodieAI.
 * File .env duoc doc thu cong de khong can cai them thu vien.
 */

if (!function_exists('foodieai_load_env')) {
    function foodieai_load_env(string $filePath): void
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $separatorPosition = strpos($line, '=');
            if ($separatorPosition === false) {
                continue;
            }

            $name = trim(substr($line, 0, $separatorPosition));
            $value = trim(substr($line, $separatorPosition + 1));

            if ($name === '' || getenv($name) !== false) {
                continue;
            }

            // Loai bo dau nhay boc gia tri trong .env neu co.
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

foodieai_load_env(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

if (!function_exists('foodieai_env')) {
    function foodieai_env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return (string) $value;
    }
}

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', foodieai_env('APP_NAME', 'FoodieAI') ?? 'FoodieAI');
define('APP_ENV', foodieai_env('APP_ENV', 'local') ?? 'local');
define('APP_DEBUG', filter_var(foodieai_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('APP_TIMEZONE', foodieai_env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh') ?? 'Asia/Ho_Chi_Minh');

$baseUrl = foodieai_env('APP_BASE_URL', '/foodieai') ?? '/foodieai';
$baseUrl = '/' . trim($baseUrl, '/');
define('APP_BASE_URL', $baseUrl === '/' ? '' : $baseUrl);

define('DB_HOST', foodieai_env('DB_HOST', '127.0.0.1') ?? '127.0.0.1');
define('DB_PORT', foodieai_env('DB_PORT', '3306') ?? '3306');
define('DB_NAME', foodieai_env('DB_NAME', 'foodieai_db') ?? 'foodieai_db');
define('DB_USER', foodieai_env('DB_USER', 'root') ?? 'root');
define('DB_PASSWORD', foodieai_env('DB_PASSWORD', '') ?? '');

// Cau hinh AI chi duoc doc o PHP backend, tuyet doi khong dua vao JavaScript.
define('AI_API_KEY', foodieai_env('AI_API_KEY', '') ?? '');
define('AI_BASE_URL', rtrim(foodieai_env('AI_BASE_URL', 'https://api.openai.com/v1') ?? 'https://api.openai.com/v1', '/'));
define('AI_MODEL', foodieai_env('AI_MODEL', 'gpt-6-luna') ?? 'gpt-6-luna');
define('AI_TIMEOUT_SECONDS', max(10, min(90, (int) foodieai_env('AI_TIMEOUT_SECONDS', '45'))));

date_default_timezone_set(APP_TIMEZONE);
