<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
if (!isset($_SESSION['user_id']))
    exit();
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'save_sound']);
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Invalid CSRF token']);
    exit();
}

$client_ip = get_client_ip();
if (!rate_limit("save_sound_{$user_id}_{$client_ip}", 15, 3600)) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'msg' => 'Too many sounds added — try again later']);
    exit();
}

$label = sanitize_input($_POST['label'] ?? '', 60);
if (empty($label) || detect_attack_patterns($label)) {
    echo json_encode(['status' => 'error', 'msg' => 'Give it a valid name']);
    exit();
}

if (!isset($_FILES['sound']) || $_FILES['sound']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'msg' => 'No audio received']);
    exit();
}

// Meme clips should be short — cap at 12 seconds' worth generously (≈2MB for webm/opus).
if ($_FILES['sound']['size'] > 4 * 1024 * 1024) {
    echo json_encode(['status' => 'error', 'msg' => 'Keep meme sounds short (a few seconds)']);
    exit();
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['sound']['tmp_name']);
finfo_close($finfo);

$allowed = ['audio/webm', 'video/webm', 'audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav'];
if (!in_array($mime, $allowed, true)) {
    echo json_encode(['status' => 'error', 'msg' => 'Unsupported audio format']);
    exit();
}

$soundsDir = __DIR__ . '/../sounds';
if (!is_dir($soundsDir))
    mkdir($soundsDir, 0755, true);

$ext = ['audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav'][$mime];
$filename = 'sound_' . bin2hex(random_bytes(8)) . '.' . $ext;

if (!move_uploaded_file($_FILES['sound']['tmp_name'], $soundsDir . '/' . $filename)) {
    echo json_encode(['status' => 'error', 'msg' => 'Could not save the sound']);
    exit();
}

$stmt = $conn->prepare("INSERT INTO meme_sounds (user_id, label, filename) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $label, $filename);
$stmt->execute();
$stmt->close();

log_security_event('Meme sound added', ['user_id' => $user_id, 'label' => $label]);
echo json_encode(['status' => 'ok', 'path' => "sounds/{$filename}", 'label' => $label]);










