<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];
$folder_id = intval($_GET['folder_id'] ?? 0);

if (!validate_int($folder_id, 1, PHP_INT_MAX)) { echo json_encode([]); exit(); }

$stmt = $conn->prepare("
    SELECT f.id FROM dm_folders f
    JOIN conversation_users cu ON cu.conversation_id = f.conversation_id AND cu.user_id = ?
    WHERE f.id = ?
");
$stmt->bind_param("ii", $user_id, $folder_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) { http_response_code(403); echo json_encode([]); exit(); }
$stmt->close();

$stmt = $conn->prepare("
    SELECT i.id as item_id, m.id as message_id, m.type, m.file_path, m.original_filename, m.file_size, m.content, u.username
    FROM dm_folder_items i
    JOIN messages m ON m.id = i.message_id
    JOIN users u ON u.id = m.sender_id
    WHERE i.folder_id = ?
    ORDER BY i.added_at DESC
");
$stmt->bind_param("i", $folder_id);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = [
        'item_id'  => (int) $row['item_id'],
        'type'     => $row['type'],
        'path'     => $row['file_path'],
        'name'     => $row['original_filename'] ?: $row['content'],
        'size'     => $row['file_size'] ? format_file_size($row['file_size']) : null,
        'by'       => $row['username'],
    ];
}
$stmt->close();
echo json_encode($out);
