<?php
/**
 * Core OOP Database Wrapper using PDO
 */

namespace Classes;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $configPath = dirname(__DIR__) . '/config/config.php';
            if (file_exists($configPath)) {
                $config = include($configPath);
                try {
                    if (isset($config['db_type']) && $config['db_type'] === 'sqlite') {
                        self::$instance = new PDO("sqlite:" . $config['db_file']);
                        self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    } else {
                        $dsn = "mysql:host={$config['db_host']};port={$config['db_port']};dbname={$config['db_name']};charset=utf8mb4";
                        self::$instance = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES => false,
                        ]);
                    }
                } catch (PDOException $e) {
                    self::setupFallbackSqlite();
                }
            } else {
                self::setupFallbackSqlite();
            }
        }
        return self::$instance;
    }

    private static function setupFallbackSqlite(): void {
        $dbFile = dirname(__DIR__) . '/storage/courses_bd.sqlite';
        try {
            self::$instance = new PDO("sqlite:" . $dbFile);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Database connection failed completely: " . $e->getMessage());
        }
    }
}
