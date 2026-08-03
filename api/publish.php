<?php
/**
 * API Endpoint: Direct publish, scheduling, or linking pages
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

use Classes\Auth;
use Classes\Security;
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

$action = trim($input['action'] ?? '');

if ($action === 'publish' || $action === 'schedule') {
    $post_id = (int)($input['post_id'] ?? 0);
    $caption = trim($input['caption'] ?? '');
    $hashtags = trim($input['hashtags'] ?? '');
    $cta = trim($input['cta'] ?? '');
    $source_url = trim($input['source_url'] ?? '');
    $image_url = trim($input['image_url'] ?? '');
    $account_id = (int)($input['account_id'] ?? 0);
    $schedule_time = trim($input['schedule_time'] ?? '');

    if (empty($caption)) {
        echo json_encode(['success' => false, 'error' => 'Post caption content is required.']);
        exit;
    }

    $db = Database::getInstance();

    // Fetch Facebook page details if provided
    $page_id = '';
    $access_token = '';
    if ($account_id > 0) {
        $stmtAcc = $db->prepare("SELECT * FROM facebook_accounts WHERE id = ? AND is_active = 1 LIMIT 1");
        $stmtAcc->execute([$account_id]);
        $acc = $stmtAcc->fetch();
        if ($acc) {
            $page_id = $acc['page_id'];
            $access_token = $acc['access_token'];
        }
    }

    // Full caption structured compilation
    $fullPostCaption = "{$caption}\n\n{$cta} {$source_url}\n\n{$hashtags}";

    if ($action === 'schedule') {
        if (empty($schedule_time)) {
            echo json_encode(['success' => false, 'error' => 'Schedule time parameter is required.']);
            exit;
        }

        // Save schedule configurations in history record
        $stmtUpdate = $db->prepare("UPDATE generated_posts SET
            facebook_account_id = ?,
            scheduled_at = ?,
            is_draft = 0
            WHERE id = ?");
        $stmtUpdate->execute([$account_id, $schedule_time, $post_id]);

        echo json_encode([
            'success' => true,
            'message' => "Post has been scheduled for publishing on Facebook on: {$schedule_time}!"
        ]);
        exit;
    }

    // Direct publish using Facebook Graph API (or mock response if not configured)
    if (empty($page_id) || empty($access_token)) {
        // Fallback mockup publish trigger
        $mockPostId = 'fb_post_' . rand(100000, 999999);
        $stmtUpdate = $db->prepare("UPDATE generated_posts SET
            published_at = CURRENT_TIMESTAMP,
            is_draft = 0,
            fb_post_id = ?
            WHERE id = ?");
        $stmtUpdate->execute([$mockPostId, $post_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Successfully published post (Mock Mode - Facebook account keys empty)!',
            'fb_post_id' => $mockPostId
        ]);
        exit;
    }

    // Actual Graph API Publish Request
    try {
        $apiEndpoint = "https://graph.facebook.com/v18.0/{$page_id}/feed";
        $postData = [
            'message' => $fullPostCaption,
            'access_token' => $access_token
        ];
        if (!empty($image_url)) {
            $apiEndpoint = "https://graph.facebook.com/v18.0/{$page_id}/photos";
            $postData['url'] = $image_url;
            $postData['caption'] = $fullPostCaption;
        }

        $ch = curl_init($apiEndpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        $res = curl_exec($ch);
        curl_close($ch);

        $fbResponse = json_decode($res, true);
        $fbPostId = $fbResponse['id'] ?? $fbResponse['post_id'] ?? '';

        if (!empty($fbPostId)) {
            $stmtUpdate = $db->prepare("UPDATE generated_posts SET
                published_at = CURRENT_TIMESTAMP,
                is_draft = 0,
                fb_post_id = ?
                WHERE id = ?");
            $stmtUpdate->execute([$fbPostId, $post_id]);

            echo json_encode([
                'success' => true,
                'message' => 'Post has been published directly to your Facebook Page!',
                'fb_post_id' => $fbPostId
            ]);
        } else {
            // Log FB payload failure and return fallback
            $errorMsg = $fbResponse['error']['message'] ?? 'Unknown Graph API Error.';
            echo json_encode([
                'success' => false,
                'error' => "Graph API Error: {$errorMsg}. Post remains saved as draft."
            ]);
        }
    } catch (\Exception $ex) {
        echo json_encode([
            'success' => false,
            'error' => 'Facebook connection exception: ' . $ex->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid action specifier.']);
}
