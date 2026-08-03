<?php
/**
 * API Endpoint: Extract Webpage Metadata
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/ArticleExtractor.php';

use Classes\Auth;
use Classes\Security;
use Classes\ArticleExtractor;

Security::startSession();

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

// Read raw JSON input
$input = json_decode(file_get_contents('php_input') ?: file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$url = trim($input['url'] ?? '');
$csrf_token = $input['csrf_token'] ?? '';

if (!Security::validateToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'Security token verification failed.']);
    exit;
}

if (empty($url)) {
    echo json_encode(['success' => false, 'error' => 'Article URL is required.']);
    exit;
}

$result = ArticleExtractor::extract($url);
echo json_encode($result);
