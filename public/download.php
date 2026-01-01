<?php
// public/download.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(404);
    exit('File not found');
}

// Get document and its related case info
$stmt = $pdo->prepare("
    SELECT d.*, c.client_id, c.assigned_to
    FROM documents d
    LEFT JOIN cases c ON d.case_id = c.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) {
    http_response_code(404);
    exit('Document not found');
}

// Permission check
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$allowed = false;

if ($role === 'admin') {
    $allowed = true;
} elseif ($d['uploaded_by'] == $user_id) {
    $allowed = true;
} elseif (!empty($d['case_id'])) {
    if ($d['client_id'] == $user_id || $d['assigned_to'] == $user_id) {
        $allowed = true;
    }
}

if (!$allowed) {
    http_response_code(403);
    exit('Forbidden');
}

// Define the file path (assuming uploads are stored in /uploads/)
$filePath = __DIR__ . '/../uploads/' . $d['filename'];

if (!is_file($filePath)) {
    http_response_code(404);
    exit('File not found');
}

// Send download headers
header('Content-Description: File Transfer');
header('Content-Type: ' . ($d['mime'] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($d['original_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

readfile($filePath);
exit;
