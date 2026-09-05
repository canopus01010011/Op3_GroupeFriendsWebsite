<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$currentUser = $_SESSION['user_id'];

// SECURITY FIX: no CSRF check previously.
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $currentUser, 'action' => 'create_conversation']);
    http_response_code(403);
    exit();
}

$otherUser = intval($_POST['other_user_id'] ?? 0);

if (!$otherUser || $otherUser == $currentUser) {
    http_response_code(400);
    exit("Invalid user.");
}

$stmt = $conn->prepare("
    SELECT cu1.conversation_id
    FROM conversation_users cu1
    JOIN conversation_users cu2 ON cu1.conversation_id = cu2.conversation_id
    WHERE cu1.user_id = ? AND cu2.user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $currentUser, $otherUser);
$stmt->execute();
$stmt->bind_result($conversationId);
$stmt->fetch();
$stmt->close();

if (!$conversationId) {
    $stmt = $conn->prepare("INSERT INTO conversations (name) VALUES (?)");
    $name = "Private";
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $conversationId = $stmt->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("
        INSERT INTO conversation_users (conversation_id, user_id)
        VALUES (?, ?), (?, ?)
    ");
    $stmt->bind_param("iiii", $conversationId, $currentUser, $conversationId, $otherUser);
    $stmt->execute();
    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode([
    'conversation_id' => $conversationId
]);
exit();
