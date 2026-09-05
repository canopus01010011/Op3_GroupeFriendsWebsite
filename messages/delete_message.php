<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user = $_SESSION['user_id'];

// SECURITY FIX: no CSRF check previously.
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $user, 'action' => 'delete_message']);
    http_response_code(403);
    exit();
}

$id = intval($_POST['id'] ?? 0);
if (!validate_int($id, 1, PHP_INT_MAX)) {
    http_response_code(400);
    exit();
}

$stmt = $conn->prepare("SELECT file_path FROM messages WHERE id=? AND sender_id=?");
$stmt->bind_param("ii", $id, $user);
$stmt->execute();
$stmt->bind_result($file);
$stmt->fetch();
$stmt->close();

if ($file && file_exists("../$file")) {
    unlink("../$file");
}

$stmt = $conn->prepare("DELETE FROM messages WHERE id=? AND sender_id=?");
$stmt->bind_param("ii", $id, $user);
$stmt->execute();
$stmt->close();
?>
