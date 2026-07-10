<?php
namespace Classes;

use Classes\Database;
use Classes\Security;
use PDO;

class Auth {
    /**
     * Authenticate a user by username/email and password, with optional remember me token
     */
    public static function login(string $usernameOrEmail, string $password, bool $remember = false): array|bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && Security::verifyPassword($password, $user['password'])) {
            Security::startSession();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $stmtUpdate = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $stmtUpdate->execute([$token, $user['id']]);

                // Set cookie for 30 days (secure, httponly)
                $cookieValue = $user['id'] . ':' . $token;
                setcookie('remember_me', $cookieValue, [
                    'expires' => time() + (30 * 24 * 60 * 60),
                    'path' => '/',
                    'secure' => isset($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }
            return $user;
        }
        return false;
    }

    /**
     * Check if a user session or remember-me cookie is active
     */
    public static function isLoggedIn(): bool {
        Security::startSession();
        if (isset($_SESSION['user_id'])) {
            return true;
        }

        // Try remember_me cookie
        if (isset($_COOKIE['remember_me'])) {
            $parts = explode(':', $_COOKIE['remember_me'], 2);
            if (count($parts) === 2) {
                $userId = (int)$parts[0];
                $token = $parts[1];

                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND remember_token = ? LIMIT 1");
                $stmt->execute([$userId, $token]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['username'] = $user['username'];
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Retrieve current logged in user details
     */
    public static function getCurrentUser(): array|bool {
        if (!self::isLoggedIn()) return false;
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Assert specified role(s) to restrict access
     */
    public static function requireRole(array|string $roles): void {
        Security::startSession();
        if (!self::isLoggedIn()) {
            header("Location: /auth.php?action=login");
            exit;
        }
        $rolesArray = is_array($roles) ? $roles : [$roles];
        if (!in_array($_SESSION['user_role'] ?? 'student', $rolesArray)) {
            header("Location: /auth.php?action=login&error=unauthorized");
            exit;
        }
    }

    /**
     * Check if current user has role
     */
    public static function hasRole(string $role): bool {
        Security::startSession();
        return ($_SESSION['user_role'] ?? '') === $role;
    }

    /**
     * Register a new user
     */
    public static function register(string $username, string $email, string $password, string $role = 'student'): bool {
        $db = Database::getInstance();

        // Check uniqueness first
        $stmtCheck = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmtCheck->execute([$username, $email]);
        if ($stmtCheck->fetch()) {
            return false;
        }

        $hashed = Security::hashPassword($password);
        $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_verified) VALUES (?, ?, ?, ?, 1)");
        return $stmt->execute([$username, $email, $hashed, $role]);
    }

    /**
     * Logout and destroy session + remember_me cookies
     */
    public static function logout(): void {
        Security::startSession();
        if (isset($_SESSION['user_id'])) {
            $db = Database::getInstance();
            $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        }

        // Delete cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        session_unset();
        session_destroy();
    }
}
