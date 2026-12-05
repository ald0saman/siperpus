<?php

declare(strict_types=1);

/**
 * Muat variabel environment dari file .env di root proyek (PHP native).
 */
function load_env(string $envPath): void
{
    if (!is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));

        if ($key === '') {
            continue;
        }

        // Hapus tanda kutip pembungkus bila ada
        if (
            strlen($val) >= 2 &&
            (
                ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                ($val[0] === "'" && $val[strlen($val) - 1] === "'")
            )
        ) {
            $val = substr($val, 1, -1);
        }

        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
            putenv("$key=$val");
        }
    }
}

function env(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    return $val === false ? $default : (string) $val;
}

load_env(__DIR__ . '/../.env');
