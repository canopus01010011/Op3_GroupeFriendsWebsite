<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

function scan_stickers($dir, $webPrefix) {
    $out = [];
    if (!is_dir($dir)) return $out;
    foreach (scandir($dir) as $f) {
        if ($f[0] === '.') continue;
        if (!preg_match('/\.(png|webp|svg)$/i', $f)) continue;
        $out[] = ['name' => pathinfo($f, PATHINFO_FILENAME), 'path' => $webPrefix . '/' . $f];
    }
    return $out;
}

echo json_encode([
    'pack'   => scan_stickers(__DIR__ . '/../stickers', 'stickers'),
    'mine'   => scan_stickers(__DIR__ . "/../stickers/user_{$user_id}", "stickers/user_{$user_id}"),
]);
