<?php
/**
 * CSRF and Form Protection checking helper block
 */
namespace Classes;

class SecurityHelper {
    public static function checkAdminCsrf(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrf($token)) {
                die("Security Error: CSRF token verification failed. Action aborted.");
            }
        }
    }
}
