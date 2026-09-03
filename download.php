<?php
/**
 * Secure Digital Download System
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

use Classes\Auth;
use Classes\Database;

Auth::startSession();

$token = $_GET['token'] ?? '';
if (empty($token)) {
    die("Invalid access.");
}

$db = Database::getInstance();

$current_user = Auth::getCurrentUser();
if (!$current_user) {
    die("You must be logged in to download files.");
}

$stmt = $db->prepare("
    SELECT od.*, p.download_file, p.download_limit
    FROM order_downloads od
    JOIN products p ON od.product_id = p.id
    JOIN orders o ON od.order_id = o.id
    WHERE od.download_token = ? AND o.payment_status = 'paid' AND o.user_id = ?
");
$stmt->execute([$token, $current_user['id']]);
$download_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$download_data) {
    die("Invalid, unauthorized, or expired download token.");
}

// Check Expiry
if ($download_data['expires_at'] && strtotime($download_data['expires_at']) < time()) {
    die("Download link has expired.");
}

// Check Limit
if ($download_data['download_limit'] !== null && $download_data['downloads_used'] >= $download_data['download_limit']) {
    die("Download limit reached.");
}

// File verification
if (empty($download_data['download_file'])) {
    die("No file associated with this product.");
}

// Full path resolution
$file_path = __DIR__ . $download_data['download_file'];
if (!file_exists($file_path)) {
    die("File not found on the server.");
}

// Update usage count
$db->prepare("UPDATE order_downloads SET downloads_used = downloads_used + 1 WHERE id = ?")->execute([$download_data['id']]);

// Serve the file
$filename = basename($file_path);
$mime_type = mime_content_type($file_path) ?: 'application/octet-stream';
$filesize = filesize($file_path);

// Disable output buffering
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . $filesize);

readfile($file_path);
die();
