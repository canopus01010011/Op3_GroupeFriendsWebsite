<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['status' => 'error']);
    exit();
}

$item_id = intval($_POST['item_id'] ?? 0);
if (!validate_int($item_id, 1, PHP_INT_MAX)) { echo json_encode(['status' => 'error']); exit(); }

$stmt = $conn->prepare("
    DELETE i FROM dm_folder_items i
    JOIN dm_folders f ON f.id = i.folder_id
    JOIN conversation_users cu ON cu.conversation_id = f.conversation_id AND cu.user_id = ?
    WHERE i.id = ?
");
$stmt->bind_param("ii", $user_id, $item_id);
$stmt->execute();
$stmt->close();

echo json_encode(['status' => 'ok']);
