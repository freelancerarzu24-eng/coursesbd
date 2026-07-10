<?php
namespace Classes;

class Security {
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
            session_start();
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function sanitize(string $data): string {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    public static function csrfToken(): string {
        self::startSession();
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function generateToken(): string {
        self::startSession();
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function validateCsrf(string $token): bool {
        self::startSession();
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    public static function validateToken(string $token): bool {
        return self::validateCsrf($token);
    }

    public static function sendHeaders(): void {
        header("X-Frame-Options: SAMEORIGIN");
        header("X-Content-Type-Options: nosniff");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
    }

    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
}
