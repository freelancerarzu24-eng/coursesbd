<?php
namespace Classes;

use Classes\Database;
use Classes\Security;
use PDO;

class Auth {
    public static function login(string $usernameOrEmail, string $password): array|bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && Security::verifyPassword($password, $user['password'])) {
            Security::startSession();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            return $user;
        }
        return false;
    }

    public static function isLoggedIn(): bool {
        Security::startSession();
        return isset($_SESSION['user_id']);
    }

    public static function getCurrentUser(): array|bool {
        if (!self::isLoggedIn()) return false;
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function requireRole(array $roles): void {
        Security::startSession();
        if (!self::isLoggedIn()) {
            header("Location: /auth.php?action=login");
            exit;
        }
        if (!in_array($_SESSION['user_role'] ?? 'student', $roles)) {
            header("Location: /auth.php?action=login&error=unauthorized");
            exit;
        }
    }

    public static function hasRole(string $role): bool {
        Security::startSession();
        return ($_SESSION['user_role'] ?? '') === $role;
    }

    public static function register(string $username, string $email, string $password, string $role = 'student'): bool {
        $db = Database::getInstance();
        $hashed = Security::hashPassword($password);
        $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_verified) VALUES (?, ?, ?, ?, 1)");
        return $stmt->execute([$username, $email, $hashed, $role]);
    }

    public static function logout(): void {
        Security::startSession();
        session_unset();
        session_destroy();
    }
}
