<?php
namespace Classes;

use Classes\Database;
use PDO;

class PDFService {
    public static function getAll(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT p.*, c.name as category_name FROM pdf_library p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $data): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO pdf_library (title, slug, file_path, category_id, is_premium, description, tags, meta_title, meta_desc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['file_path'],
            $data['category_id'] ?? null,
            $data['is_premium'] ?? 0,
            $data['description'] ?? '',
            $data['tags'] ?? '',
            $data['meta_title'] ?? $data['title'],
            $data['meta_desc'] ?? ''
        ]);
    }
}

class QuizService {
    public static function getAll(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT q.*, c.name as category_name FROM quizzes q LEFT JOIN categories c ON q.category_id = c.id ORDER BY q.created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getQuestions(int $quizId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
        $stmt->execute([$quizId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function saveResult(array $data): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO quiz_results (user_id, quiz_id, score, total_questions, correct_answers, wrong_answers, time_taken_seconds, certificate_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['user_id'],
            $data['quiz_id'],
            $data['score'],
            $data['total_questions'],
            $data['correct_answers'],
            $data['wrong_answers'],
            $data['time_taken_seconds'],
            $data['certificate_code']
        ]);
    }

    public static function getLeaderboard(int $quizId, int $limit = 10): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT r.*, u.username, u.profile_photo FROM quiz_results r JOIN users u ON r.user_id = u.id WHERE r.quiz_id = ? ORDER BY r.score DESC, r.time_taken_seconds ASC LIMIT " . (int)$limit);
        $stmt->execute([$quizId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
