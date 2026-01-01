<?php
// public/upload_doc.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ .'/../public/layout.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: documents.php'); exit; }
if (!isset($_FILES['document'])) { flash_set('error','No file uploaded'); header('Location: documents.php'); exit; }

$f = $_FILES['document'];
if ($f['error'] !== UPLOAD_ERR_OK) { flash_set('error','Upload error'); header('Location: documents.php'); exit; }

// sanitize filename and store outside webroot
$orig = $f['name'];
$ext = pathinfo($orig, PATHINFO_EXTENSION);
$safe = bin2hex(random_bytes(8)).'_'.preg_replace('/[^A-Za-z0-9._-]/','_', $orig);
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0755,true);
$dest = UPLOAD_DIR . $safe;
if (!move_uploaded_file($f['tmp_name'],$dest)) { flash_set('error','Failed to move file'); header('Location: documents.php'); exit; }

$case_id = $_POST['case_id'] ?: null;
$access_role = $_POST['access_role'] ?? 'lawyer';
$stmt = $pdo->prepare("INSERT INTO documents (case_id,uploaded_by,filename,original_name,mime,size,access_role) VALUES(?,?,?,?,?,?,?)");
$stmt->execute([$case_id,$_SESSION['user_id'],$safe,$orig,$f['type'],$f['size'],$access_role]);

flash_set('success','File uploaded.');
log_action($_SESSION['user_id'],'upload_document',$orig);
header('Location: documents.php'); exit;
