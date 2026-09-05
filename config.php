<?php
// Load environment variables
require_once __DIR__ . '/includes/env.php';

// ---------------------------------------------------------------------
// SECURITY NOTE:
// Do NOT put real hostnames/usernames/db names as fallback defaults here.
// If this file is ever re-shared, screenshotted, or committed to a public
// repo, hardcoded fallbacks leak infrastructure details even if the
// password itself is empty. Every value must come from .env — no exceptions.
// ---------------------------------------------------------------------
$servername = EnvLoader::get('DB_HOST');
$username = EnvLoader::get('DB_USERNAME');
$password = EnvLoader::get('DB_PASSWORD');
$dbname = EnvLoader::get('DB_NAME');

$missing = [];
if (empty($servername))
    $missing[] = 'DB_HOST';
if (empty($username))
    $missing[] = 'DB_USERNAME';
if (empty($password))
    $missing[] = 'DB_PASSWORD';
if (empty($dbname))
    $missing[] = 'DB_NAME';

if (!empty($missing)) {
    // Never echo which values were expected in production — log it instead.
    error_log('[CONFIG ERROR] Missing required .env keys: ' . implode(', ', $missing));
    http_response_code(500);
    die('Server configuration error. Please try again later.');
}

mysqli_report(MYSQLI_REPORT_OFF); // don't let mysqli throw errors with connection details to output
$conn = @new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Log the real reason server-side only. Never expose host/user/driver
    // details to the browser — that's free recon for an attacker.
    error_log('[DB CONNECTION ERROR] ' . $conn->connect_error);
    http_response_code(500);
    die('Service temporarily unavailable. Please try again later.');
}

// Set charset to UTF-8 for security (prevents certain charset-based SQLi tricks)
$conn->set_charset('utf8mb4');

// Disable verbose PHP errors in production (set APP_DEBUG=true in .env only on a dev copy)
if (EnvLoader::get('APP_DEBUG', 'false') !== 'true') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL); // still log everything, just don't display
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
?>