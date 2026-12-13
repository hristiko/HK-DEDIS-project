<?php declare(strict_types=1);

class AuthSession
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $isHttps = !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        if (!session_start()) {
            throw new RuntimeException(
                'Unable to start session.'
            );
        }
    }

    public static function login(array $user): void
    {
        self::start();

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Unable to regenerate session.'
            );
        }

        $_SESSION = [
            'user' => $user
        ];
    }

    public static function user(): ?array
    {
        self::start();

        return $_SESSION['user'] ?? null;
    }

    public static function isAuthenticated(): bool
    {
        return self::user() !== null;
    }

    public static function logout(): void
    {
        self::start();

        $_SESSION = [];

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Unable to regenerate session.'
            );
        }
    }

    public static function csrfToken(): string
    {
        self::start();

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(
        string $token
    ): bool {
        self::start();

        return isset($_SESSION['csrf_token']) &&
            hash_equals($_SESSION['csrf_token'], $token);
    }
}