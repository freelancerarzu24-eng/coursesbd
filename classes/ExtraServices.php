<?php
namespace Classes;

use Classes\Database;
use PDO;

class CommentService {
    public static function getPostComments(int $postId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT c.*, u.username, u.profile_photo FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? AND c.is_approved = 1 ORDER BY c.created_at ASC");
        $stmt->execute([$postId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $data): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO comments (post_id, user_id, parent_id, comment_text, is_approved) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['post_id'],
            $data['user_id'],
            $data['parent_id'] ?? null,
            $data['comment_text'],
            $data['is_approved'] ?? 1
        ]);
    }
}

class AdsService {
    public static function getActiveAd(string $slotType): array|bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM advertisements WHERE slot_type = ? AND is_enabled = 1 AND (start_date IS NULL OR start_date <= CURRENT_DATE) AND (end_date IS NULL OR end_date >= CURRENT_DATE) LIMIT 1");
        $stmt->execute([$slotType]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

class SEOService {
    public static function calculateScore(string $content, string $focusKeyword): int {
        if (empty($focusKeyword)) return 50;
        $score = 40;

        $contentLower = mb_strtolower($content);
        $keywordLower = mb_strtolower($focusKeyword);
        $count = mb_substr_count($contentLower, $keywordLower);

        if ($count > 0) {
            $score += 20;
            if ($count >= 3 && $count <= 8) {
                $score += 15;
            }
        }

        $wordCount = str_word_count(strip_tags($content));
        if ($wordCount > 300) {
            $score += 15;
        }
        if ($wordCount > 600) {
            $score += 10;
        }

        return min($score, 100);
    }
}
