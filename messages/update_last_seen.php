<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE users SET last_seen=NOW() WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();
?>
