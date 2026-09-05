<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not authenticated');
}
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config.php';

$user_id = $_SESSION['user_id'];

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'send_message']);
    http_response_code(403);
    exit('Invalid CSRF token');
}

$client_ip = get_client_ip();
if (!rate_limit("message_{$user_id}_{$client_ip}", 30, 60)) {
    log_security_event('Message rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    http_response_code(429);
    exit('Message rate limit exceeded');
}

$conversation_id = intval($_POST['conversation_id'] ?? 0);
if (!validate_int($conversation_id, 1, PHP_INT_MAX)) {
    http_response_code(400);
    exit('Invalid conversation');
}

if ($conversation_id !== 1) {
    $stmt = $conn->prepare("SELECT 1 FROM conversation_users WHERE conversation_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $conversation_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $is_member = $stmt->num_rows > 0;
    $stmt->close();

    if (!$is_member) {
        log_security_event('Blocked message to conversation user is not part of', ['user_id' => $user_id, 'conversation_id' => $conversation_id]);
        http_response_code(403);
        exit('Not a member of this conversation');
    }
}

$content = sanitize_input($_POST['content'] ?? '', 5000);
$requested_type = $_POST['type'] ?? null;
$replyToId = intval($_POST['reply_to_id'] ?? 0);
$file_path = null;
$original_filename = null;
$file_size = null;

if ($content && detect_attack_patterns($content)) {
    log_security_event('Attack pattern detected in message', ['user_id' => $user_id]);
    http_response_code(400);
    exit('Message content rejected');
}

/* ---------- GIF (hotlinked, host-allowlisted) ---------- */
if ($requested_type === 'gif') {
    $gifUrl = $_POST['gif_url'] ?? '';
    $allowed_hosts = ['media.giphy.com', 'media0.giphy.com', 'media1.giphy.com', 'media2.giphy.com', 'media3.giphy.com', 'media4.giphy.com', 'i.giphy.com', 'media.tenor.com'];
    $host = parse_url($gifUrl, PHP_URL_HOST);
    if (!$gifUrl || !filter_var($gifUrl, FILTER_VALIDATE_URL) || !in_array($host, $allowed_hosts, true)) {
        log_security_event('Rejected gif url', ['user_id' => $user_id, 'url' => $gifUrl]);
        http_response_code(400);
        exit('Invalid GIF URL');
    }
    $file_path = $gifUrl;
}

/* ---------- Sticker (must live under stickers/) ---------- */
if ($requested_type === 'sticker') {
    $stickerPath = ltrim($_POST['sticker_path'] ?? '', '/');
    $real = realpath(__DIR__ . '/../' . $stickerPath);
    $stickersRoot = realpath(__DIR__ . '/../stickers');
    if (!$real || !$stickersRoot || strpos($real, $stickersRoot) !== 0 || !is_file($real)) {
        log_security_event('Rejected sticker path', ['user_id' => $user_id, 'path' => $stickerPath]);
        http_response_code(400);
        exit('Invalid sticker');
    }
    $file_path = $stickerPath;
}

/* ---------- Sound (must live under sounds/) ---------- */
if ($requested_type === 'sound_ref') {
    $soundPath = ltrim($_POST['sound_path'] ?? '', '/');
    $real = realpath(__DIR__ . '/../' . $soundPath);
    $soundsRoot = realpath(__DIR__ . '/../sounds');
    if (!$real || !$soundsRoot || strpos($real, $soundsRoot) !== 0 || !is_file($real)) {
        log_security_event('Rejected sound path', ['user_id' => $user_id, 'path' => $soundPath]);
        http_response_code(400);
        exit('Invalid sound');
    }
    $file_path = $soundPath;
    $requested_type = 'sound';
}

/* ---------- Uploaded file (image / video / voice / generic) ---------- */
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../messages/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        harden_upload_dir($uploadDir);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detected_mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);

    if (in_array($detected_mime, ['audio/webm', 'video/webm'], true) && $_FILES['file']['size'] <= 52428800) {
        $validation = ['success' => true, 'mime_type' => 'audio/webm'];
    } else {
        $validation = validate_any_file_upload($_FILES['file'], 52428800);
    }

    if (!$validation['success']) {
        log_security_event('Invalid file upload attempt', ['user_id' => $user_id, 'error' => $validation['error'] ?? 'unknown']);
        http_response_code(400);
        exit($validation['error'] ?? 'Invalid file upload');
    }

    $original_filename = $_FILES['file']['name'];
    $file_size = $_FILES['file']['size'];
    $filename = generate_secure_filename($original_filename);
    $targetFile = $uploadDir . $filename;

    if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
        $file_path = 'messages/uploads/' . $filename;
        if (!$requested_type) {
            $mime = $validation['mime_type'];
            if (str_contains($mime, 'image'))
                $requested_type = 'image';
            elseif (str_contains($mime, 'video'))
                $requested_type = 'video';
            elseif (str_contains($mime, 'audio'))
                $requested_type = 'audio';
            else
                $requested_type = 'file';
        }
    } else {
        log_security_event('File upload failed', ['user_id' => $user_id]);
        http_response_code(500);
        exit('File upload failed');
    }
}

$file_type = $requested_type ?: 'text';
if (!$content && !$file_path) {
    http_response_code(400);
    exit('Message is empty');
}

if ($replyToId > 0) {
    $replyColumnCheck = $conn->query("SHOW COLUMNS FROM messages LIKE 'reply_to_id'");
    if (!$replyColumnCheck || $replyColumnCheck->num_rows === 0) {
        http_response_code(409);
        exit('Reply feature is not enabled. Run reply_migration.sql first.');
    }
    $replyColumnCheck->free();

    $replyCheck = $conn->prepare("SELECT 1 FROM messages WHERE id = ? AND conversation_id = ?");
    if (!$replyCheck) {
        http_response_code(500);
        exit('Could not validate reply');
    }
    $replyCheck->bind_param("ii", $replyToId, $conversation_id);
    $replyCheck->execute();
    $replyCheck->store_result();
    if ($replyCheck->num_rows === 0) {
        $replyCheck->close();
        http_response_code(400);
        exit('Invalid reply target');
    }
    $replyCheck->close();
} else {
    $replyToId = null;
}

$conn->begin_transaction();

$nextIdResult = $conn->query("SELECT id FROM messages ORDER BY id DESC LIMIT 1 FOR UPDATE");
if (!$nextIdResult) {
    $conn->rollback();
    log_security_event('DB error allocating message id', ['user_id' => $user_id, 'error' => $conn->error]);
    http_response_code(500);
    exit('Could not allocate message id');
}
$lastIdRow = $nextIdResult->fetch_assoc();
$nextId = $lastIdRow ? ((int) $lastIdRow['id'] + 1) : 1;
$nextIdResult->free();

$insertSql = $replyToId === null
    ? "INSERT INTO messages (id, sender_id, conversation_id, content, type, file_path, original_filename, file_size) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    : "INSERT INTO messages (id, sender_id, conversation_id, content, type, file_path, original_filename, file_size, reply_to_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insertSql);
if (!$stmt) {
    $conn->rollback();
    log_security_event('DB prepare error inserting message', ['user_id' => $user_id, 'error' => $conn->error]);
    http_response_code(500);
    exit('Could not prepare message');
}
if ($replyToId === null) {
    $stmt->bind_param("iiissssi", $nextId, $user_id, $conversation_id, $content, $file_type, $file_path, $original_filename, $file_size);
} else {
    $stmt->bind_param("iiissssii", $nextId, $user_id, $conversation_id, $content, $file_type, $file_path, $original_filename, $file_size, $replyToId);
}

if (!$stmt->execute()) {
    log_security_event('DB error inserting message', ['user_id' => $user_id, 'error' => $stmt->error]);
    http_response_code(500);
    $conn->rollback();
    $stmt->close();
    exit('Could not save message');
}
$stmt->close();
$conn->commit();
http_response_code(201);