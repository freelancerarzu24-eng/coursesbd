<?php
/**
 * API Endpoint: Generate AI Post captions, hashtags & CTA
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';
require_once __DIR__ . '/../classes/AIService.php';

use Classes\Auth;
use Classes\Security;
use Classes\AIService;
use Classes\Database;

Security::startSession();

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php_input') ?: file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$csrf_token = $input['csrf_token'] ?? '';
if (!Security::validateToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'Security token verification failed.']);
    exit;
}

$article_url = trim($input['article_url'] ?? '');
$title = trim($input['title'] ?? '');
$description = trim($input['description'] ?? '');
$featured_image = trim($input['featured_image'] ?? '');
$content = trim($input['content'] ?? '');
$language = trim($input['language'] ?? 'en');
$style = trim($input['style'] ?? 'Professional');

if (empty($article_url)) {
    echo json_encode(['success' => false, 'error' => 'Article URL is required to save post logs.']);
    exit;
}

$response = AIService::generate([
    'title' => $title,
    'description' => $description,
    'content' => $content,
    'style' => $style,
    'language' => $language
]);

if ($response && isset($response['short_version'])) {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO generated_posts (
            article_url, title, description, featured_image, language, style,
            caption_short, caption_medium, caption_long, hashtags, cta, is_draft
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");

        $stmt->execute([
            $article_url,
            $title ?: 'Untitled Post',
            $description,
            $featured_image,
            $language,
            $style,
            $response['short_version'],
            $response['medium_version'],
            $response['long_version'],
            $response['hashtags'],
            $response['cta']
        ]);

        $postId = $db->lastInsertId();

        // Log action in audit trace
        $user_id = $_SESSION['user_id'] ?? null;
        $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmtLog->execute([
            $user_id,
            'Generate Post',
            "Generated AI post versions for url: {$article_url} under style {$style}",
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        echo json_encode([
            'success' => true,
            'post_id' => $postId,
            'data' => $response
        ]);
    } catch (\Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Saved locally with errors: ' . $e->getMessage(),
            'data' => $response
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'AI Generation failed to retrieve structure correctly.']);
}
