<?php
namespace Classes;

use Classes\Database;
use PDO;

class Post {
    public static function getLatest(string $type = 'post', int $limit = 10, int $categoryId = null): array {
        $db = Database::getInstance();
        $sql = "SELECT p.*, c.name as category_name, u.username as author_name
                FROM posts p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN users u ON p.author_id = u.id
                WHERE p.status = 'published'";

        $params = [];
        if ($type !== 'all') {
            $sql .= " AND p.post_type = ?";
            $params[] = $type;
        }
        if ($categoryId !== null) {
            $sql .= " AND p.category_id = ?";
            $params[] = $categoryId;
        }

        $sql .= " ORDER BY p.created_at DESC LIMIT " . (int)$limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getBySlug(string $slug): array|bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT p.*, c.name as category_name, u.username as author_name, u.profile_photo as author_avatar
                              FROM posts p
                              LEFT JOIN categories c ON p.category_id = c.id
                              LEFT JOIN users u ON p.author_id = u.id
                              WHERE p.slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function getEditorsChoice(int $limit = 5): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT p.*, c.name as category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_editors_choice = 1 AND p.status = 'published' ORDER BY p.created_at DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function search(string $query, int $limit = 20): array {
        $db = Database::getInstance();
        $searchQuery = "%" . $query . "%";
        $stmt = $db->prepare("SELECT p.*, c.name as category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'published' AND (p.title LIKE ? OR p.content LIKE ?) ORDER BY p.created_at DESC LIMIT " . (int)$limit);
        $stmt->execute([$searchQuery, $searchQuery]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $data): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO posts (title, slug, content, excerpt, featured_image, video_url, pdf_file, is_premium, author_id, category_id, post_type, status, reading_time, is_featured, is_trending, is_popular, is_editors_choice, tags, meta_title, meta_desc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $data['excerpt'] ?? null,
            $data['featured_image'] ?? null,
            $data['video_url'] ?? null,
            $data['pdf_file'] ?? null,
            $data['is_premium'] ?? 0,
            $data['author_id'],
            $data['category_id'] ?? null,
            $data['post_type'] ?? 'post',
            $data['status'] ?? 'published',
            $data['reading_time'] ?? 3,
            $data['is_featured'] ?? 0,
            $data['is_trending'] ?? 0,
            $data['is_popular'] ?? 0,
            $data['is_editors_choice'] ?? 0,
            $data['tags'] ?? '',
            $data['meta_title'] ?? $data['title'],
            $data['meta_desc'] ?? ''
        ]);
    }

    public static function incrementViews(int $id): void {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE posts SET views_count = views_count + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
}
