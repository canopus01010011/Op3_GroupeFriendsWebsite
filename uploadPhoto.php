<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

// SECURITY FIX: no CSRF check previously.
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'] ?? 'unknown', 'action' => 'upload_photo']);
    die("Invalid CSRF token.");
}

// SECURITY FIX: no rate limiting previously.
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "album_upload_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 10, 3600)) { // 10 upload batches per hour
    log_security_event('Album upload rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: albumPage.php?error=rate_limit");
    exit();
}

if (isset($_FILES['photos'])) {
    // SECURITY FIX: previously checked MIME type only via mime_content_type()
    // with a 100MB cap, no extension/MIME cross-check, no random filename
    // guarantee. Now routed through the shared validate_file_upload() which
    // also verifies the extension actually matches the detected MIME type.
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm', 'video/ogg'];
    $max_size = (int) EnvLoader::get('MAX_FILE_SIZE', 5242880);

    $dir = "uploads/";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $uploaded_any = false;

    foreach ($_FILES['photos']['tmp_name'] as $key => $tmpName) {
        if ($_FILES['photos']['error'][$key] !== UPLOAD_ERR_OK) {
            continue;
        }

        // Build a single-file $_FILES-shaped array for validate_file_upload()
        $singleFile = [
            'name'     => $_FILES['photos']['name'][$key],
            'type'     => $_FILES['photos']['type'][$key],
            'tmp_name' => $tmpName,
            'error'    => $_FILES['photos']['error'][$key],
            'size'     => $_FILES['photos']['size'][$key],
        ];

        // Video extensions aren't in security.php's extension map, so we
        // do a MIME-only check for videos and the stricter check for images.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmpName);
        finfo_close($finfo);

        $ok = false;
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
            $validation = validate_file_upload($singleFile, $allowedTypes, $max_size);
            $ok = $validation['success'];
        } elseif (in_array($mime, ['video/mp4', 'video/webm', 'video/ogg']) && $singleFile['size'] <= $max_size) {
            $ok = true;
        }

        if (!$ok) {
            log_security_event('Rejected album upload', ['user_id' => $user_id, 'filename' => $singleFile['name'], 'mime' => $mime]);
            continue;
        }

        $newName = generate_secure_filename($singleFile['name']);
        $target = $dir . $newName;

        if (move_uploaded_file($tmpName, $target)) {
            $stmt = $conn->prepare("INSERT INTO album (filename, user_id) VALUES (?, ?)");
            $stmt->bind_param("si", $newName, $user_id);
            $stmt->execute();
            $stmt->close();
            $uploaded_any = true;
            log_security_event('Album file uploaded', ['user_id' => $user_id, 'filename' => $newName]);
        }
    }

    header("Location: albumPage.php" . ($uploaded_any ? "" : "?error=upload_failed"));
    exit();
}

header("Location: albumPage.php");
exit();
?>
