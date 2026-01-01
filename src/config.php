<?php
// Strict security headers
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: microphone=(), camera=()");

// Session cookie parameters (for HTTPS, enable secure flag)
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Flutterwave configuration (add to src/config.php)
define('FLW_PUBLIC_KEY', 'FLWPUBK_TEST-16b607717f824ba368270f9f5ba21e38-X');   // sandbox/public
define('FLW_SECRET_KEY', 'FLWSECK_TEST-fdd6fdd931a17d85b6bf264ea84d45da-X');   // sandbox/secret
define('FLW_SECRET_HASH', 'FLWSECK_TEST8eeb43de46c6');       // set this value in Flutterwave Dashboard -> Webhooks
define('FLW_BASE_URL', 'https://api.flutterwave.com/v3'); // v3 base
// Your domain (used for redirect_url)
define('APP_BASE_URL', 'http://localhost/legal-aid/public'); // update to your actual domain


// src/config.php
session_start();

// adjust these for your environment
define('DB_HOST','localhost');
define('DB_NAME','legal-aid');
define('DB_USER','root');
define('DB_PASS',''); // set your MySQL password

define('SITE_NAME','Automated Legal Access');
define('BASE_PATH',''); // if placed in a subfolder, set e.g. '/legal_aid/public'
define('UPLOAD_DIR', __DIR__ . '/../uploads/legal-aid.');

// secure cookie settings for production (uncomment when using HTTPS)
// session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax']);

try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // in development show message; in production log and show generic error
    die("DB Connection failed: " . $e->getMessage());
}
