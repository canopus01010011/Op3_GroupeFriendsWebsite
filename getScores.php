<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: previously had no auth check at all.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$result = $conn->query("SELECT game_name,
    (souheil_score + lilya_score + nazim_score + soumeya_score + younesd_score + wassim_score + younes0_score)/7 AS average_score
    FROM games");

$names = [];
$scores = [];

while ($row = $result->fetch_assoc()) {
    $names[] = $row['game_name'];
    $scores[] = $row['average_score'];
}

echo json_encode(['names' => $names, 'scores' => $scores]);
?>
