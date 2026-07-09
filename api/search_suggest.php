<?php
/**
 * REST API for search suggest auto completion
 */

header("Content-Type: application/json");

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Post.php';

use Classes\Post;

$query = trim($_GET['q'] ?? '');
if (empty($query) || strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$results = Post::search($query, 6);
$formatted = [];
foreach ($results as $item) {
    $formatted[] = [
        'id' => $item['id'],
        'title' => $item['title'],
        'slug' => $item['slug']
    ];
}

echo json_encode($formatted);
exit;
