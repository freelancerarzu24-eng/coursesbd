<?php
namespace Classes;

use Classes\Database;
use PDO;

class App {
    private static ?array $settings = null;

    public static function getSetting(string $key, $default = ''): string {
        if (self::$settings === null) {
            self::loadSettings();
        }
        return self::$settings[$key] ?? $default;
    }

    public static function loadSettings(): void {
        self::$settings = [];
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                self::$settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Exception $e) {
            self::$settings = [
                'site_name' => 'Courses BD',
                'site_url' => 'http://localhost:8000',
                'primary_color' => '#2563EB',
                'secondary_color' => '#14B8A6',
                'accent_color' => '#F59E0B',
                'maintenance_mode' => '0',
                'coming_soon_mode' => '0'
            ];
        }
    }

    public static function updateSetting(string $key, string $value): bool {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value");
            try {
                $stmt->execute([$key, $value]);
            } catch (\Exception $e) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            }
            self::$settings[$key] = $value;
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
