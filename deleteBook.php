<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?error=1");
    exit();
}

// SECURITY FIX: this endpoint previously deleted via a plain GET request
// (<a href="deleteBook.php?id=5">), which a CSRF token cannot meaningfully
// protect — any <img>/<a> on another site can trigger a GET. Now POST-only
// with a required CSRF token, matching deletePhoto.php/deleteSuggestion.php.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: booksPage.php?error=invalid");
    exit();
}

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'], 'action' => 'delete_book']);
    header("Location: booksPage.php?error=invalid");
    exit();
}

// Rate limiting for deletions
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "delete_book_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 20, 3600)) { // 20 deletions per hour
    log_security_event('Book deletion rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: booksPage.php?error=rate_limit");
    exit();
}

$id = intval($_POST['id'] ?? 0);

// Validate ID
if (!validate_int($id, 1, PHP_INT_MAX)) {
    log_security_event('Invalid book ID for deletion', ['user_id' => $user_id, 'id' => $id]);
    header("Location: booksPage.php?error=invalid");
    exit();
}

// Verify ownership
$stmt = $conn->prepare("SELECT user_id FROM books WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($owner_id);
$stmt->fetch();
$stmt->close();

if ($owner_id !== null && $owner_id == $user_id) {
    $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    log_security_event('Book deleted successfully', ['user_id' => $user_id, 'book_id' => $id]);
} else {
    log_security_event('Unauthorized book deletion attempt', ['user_id' => $user_id, 'book_id' => $id, 'owner_id' => $owner_id]);
}

header("Location: booksPage.php");
exit();
?>