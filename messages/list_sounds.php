<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$res = $conn->query("
    SELECT ms.id, ms.label, ms.filename, u.username
    FROM meme_sounds ms
    JOIN users u ON ms.user_id = u.id
    ORDER BY ms.created_at DESC
");

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = [
        'id'     => (int) $row['id'],
        'label'  => $row['label'],
        'path'   => 'sounds/' . $row['filename'],
        'by'     => $row['username'],
    ];
}
echo json_encode($out);
