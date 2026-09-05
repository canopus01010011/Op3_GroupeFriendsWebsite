<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user_id = $_SESSION['user_id'];

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'mark_seen']);
    http_response_code(403);
    exit();
}

$conversation_id = intval($_POST['conversation_id'] ?? 0);

if (!validate_int($conversation_id, 1, PHP_INT_MAX)) {
    http_response_code(400);
    exit();
}

if ($conversation_id !== 1) {
    $stmt = $conn->prepare("SELECT 1 FROM conversation_users WHERE conversation_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $conversation_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $is_member = $stmt->num_rows > 0;
    $stmt->close();

    if (!$is_member) {
        log_security_event('Blocked mark_seen for conversation user is not part of', ['user_id' => $user_id, 'conversation_id' => $conversation_id]);
        http_response_code(403);
        exit();
    }
}

$stmt = $conn->prepare("
    UPDATE messages
    SET seen_at = NOW()
    WHERE conversation_id = ?
      AND sender_id != ?
      AND seen_at IS NULL
");
$stmt->bind_param("ii", $conversation_id, $user_id);
$stmt->execute();
$stmt->close();

header('Content-Type: application/json');
echo json_encode(['status' => 'ok']);
exit();
?>
