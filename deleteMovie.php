<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?error=1");
    exit();
}

// SECURITY FIX: converted from GET to POST + CSRF (see deleteBook.php for
// the full rationale). This closes the last GET-based destructive action
// flagged as the biggest remaining gap in the previous audit pass.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: moviePage.php?error=invalid");
    exit();
}

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'], 'action' => 'delete_movie']);
    header("Location: moviePage.php?error=invalid");
    exit();
}

$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "delete_movie_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 20, 3600)) { // 20 deletions per hour
    log_security_event('Movie deletion rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: moviePage.php?error=rate_limit");
    exit();
}

$id = intval($_POST['id'] ?? 0);

if (!validate_int($id, 1, PHP_INT_MAX)) {
    log_security_event('Invalid movie ID for deletion', ['user_id' => $user_id, 'id' => $id]);
    header("Location: moviePage.php?error=invalid");
    exit();
}

// Verify ownership before deleting
$stmt = $conn->prepare("SELECT user_id FROM movies WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($owner_id);
$stmt->fetch();
$stmt->close();

if ($owner_id !== null && $owner_id == $user_id) {
    $stmt = $conn->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    log_security_event('Movie deleted successfully', ['user_id' => $user_id, 'movie_id' => $id]);
} else {
    log_security_event('Unauthorized movie deletion attempt', ['user_id' => $user_id, 'movie_id' => $id, 'owner_id' => $owner_id]);
}

header("Location: moviePage.php");
exit();
?>