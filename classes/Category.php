<?php
namespace Classes;

use Classes\Database;
use PDO;

class Category {
    public static function getAll(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT * FROM categories ORDER BY sort_order ASC, name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getFeatured(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT * FROM categories WHERE is_featured = 1 ORDER BY sort_order ASC LIMIT 12");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getBySlug(string $slug): array|bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM categories WHERE slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function create(array $data): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO categories (name, slug, description, parent_id, is_featured, sort_order, icon, meta_title, meta_desc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? '',
            $data['parent_id'] ?? null,
            $data['is_featured'] ?? 0,
            $data['sort_order'] ?? 0,
            $data['icon'] ?? 'bi bi-folder',
            $data['meta_title'] ?? $data['name'],
            $data['meta_desc'] ?? ''
        ]);
    }
}
