<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];
$conversation_id = intval($_GET['conversation_id'] ?? 0);

if (!validate_int($conversation_id, 1, PHP_INT_MAX)) { echo json_encode([]); exit(); }

$stmt = $conn->prepare("SELECT 1 FROM conversation_users WHERE conversation_id=? AND user_id=?");
$stmt->bind_param("ii", $conversation_id, $user_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) { http_response_code(403); echo json_encode([]); exit(); }
$stmt->close();

$stmt = $conn->prepare("
    SELECT f.id, f.name, COUNT(i.id) as item_count
    FROM dm_folders f
    LEFT JOIN dm_folder_items i ON i.folder_id = f.id
    WHERE f.conversation_id = ?
    GROUP BY f.id
    ORDER BY f.created_at DESC
");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = ['id' => (int) $row['id'], 'name' => $row['name'], 'count' => (int) $row['item_count']];
}
$stmt->close();
echo json_encode($out);
