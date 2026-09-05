<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user_id = $_SESSION['user_id'];

// SECURITY FIX: no CSRF check previously.
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'edit_message']);
    http_response_code(403);
    exit();
}

$message_id = intval($_POST['message_id'] ?? 0);
$content = sanitize_input($_POST['content'] ?? '', 5000);

if (!validate_int($message_id, 1, PHP_INT_MAX) || empty($content)) {
    http_response_code(400);
    exit();
}

if (detect_attack_patterns($content)) {
    log_security_event('Attack pattern detected in message edit', ['user_id' => $user_id]);
    exit();
}

// Ownership already enforced via sender_id=? — kept as-is, this part was correct.
$stmt = $conn->prepare("UPDATE messages SET content=? WHERE id=? AND sender_id=?");
$stmt->bind_param("sii", $content, $message_id, $user_id);
$stmt->execute();
$stmt->close();
?>
