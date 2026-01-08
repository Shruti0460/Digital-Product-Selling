<?php
require_once 'config.php';

// Get download token
$token = $_GET['token'] ?? '';
if (empty($token)) {
    die('Invalid download token');
}

// Verify download token
global $conn;
$sql = "SELECT d.*, p.file_path, p.file_name, p.title, u.email 
        FROM downloads d 
        JOIN products p ON d.product_id = p.id 
        JOIN users u ON d.user_id = u.id 
        WHERE d.download_token = ? AND d.expires_at > NOW()";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $token);
$stmt->execute();
$download = $stmt->get_result()->fetch_assoc();

if (!$download) {
    die('Invalid or expired download link');
}

// Check if user is logged in (optional security)
if (!is_logged_in() || $_SESSION['user_id'] != $download['user_id']) {
    die('Unauthorized access');
}

// Check download limit
if ($download['download_count'] >= $download['max_downloads']) {
    die('Download limit exceeded');
}

// Increment download count
$sql = "UPDATE downloads SET download_count = download_count + 1, last_downloaded_at = NOW() WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $download['id']);
$stmt->execute();

// Log activity
log_activity($download['user_id'], 'file_downloaded', "Downloaded: {$download['title']}");

// Get file path
$file_path = UPLOAD_PATH . $download['file_path'];
if (!file_exists($file_path)) {
    die('File not found');
}

// Send file
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($download['file_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));

readfile($file_path);
exit;
?>
