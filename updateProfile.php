<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Rate limiting for profile updates
$client_ip = get_client_ip();
$userId = $_SESSION['user_id'];
$identifier = "profile_update_{$userId}_{$client_ip}";

if (!rate_limit($identifier, 10, 3600)) { // 10 updates per hour
    log_security_event('Profile update rate limit exceeded', ['user_id' => $userId, 'ip' => $client_ip]);
    header("Location: editProfile.php?id=$userId&error=rate_limit");
    exit();
}

// Validate CSRF token
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $userId, 'action' => 'update_profile']);
    die("Invalid CSRF token.");
}

// Sanitize and validate inputs
$full_name  = sanitize_input($_POST['full_name'] ?? '', 100);
$nickname   = sanitize_input($_POST['nickname'] ?? '', 50);
$birth_date = $_POST['birth_date'] ?? '';
$mbti       = sanitize_input($_POST['mbti'] ?? '', 10);
$likes      = sanitize_input($_POST['likes'] ?? '', 1000);
$dislikes   = sanitize_input($_POST['dislikes'] ?? '', 1000);

// Validate date format
if (!empty($birth_date) && !validate_date($birth_date)) {
    log_security_event('Invalid birth date format', ['user_id' => $userId, 'birth_date' => $birth_date]);
    header("Location: editProfile.php?id=$userId&error=invalid_date");
    exit();
}

// Check for attack patterns
$fields_to_check = [$full_name, $nickname, $mbti, $likes, $dislikes];
foreach ($fields_to_check as $field) {
    if (detect_attack_patterns($field)) {
        log_security_event('Attack pattern detected in profile update', ['user_id' => $userId]);
        header("Location: editProfile.php?id=$userId&error=invalid_input");
        exit();
    }
}

$profilePath = null;

/* ---------- PROFILE PICTURE UPLOAD ---------- */
if (!empty($_FILES['profile_picture']['name'])) {
    $dir = "profiles/";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Validate file upload
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $max_size = (int) EnvLoader::get('MAX_FILE_SIZE', 5242880);
    
    $validation = validate_file_upload($_FILES['profile_picture'], $allowedTypes, $max_size);
    
    if (!$validation['success']) {
        log_security_event('Invalid profile picture upload in update', ['user_id' => $userId, 'error' => $validation['error']]);
        header("Location: editProfile.php?id=$userId&error=invalid_file");
        exit();
    }
    
    $profilePath = $dir . generate_secure_filename($_FILES['profile_picture']['name']);
    move_uploaded_file($_FILES['profile_picture']['tmp_name'], $profilePath);
}

/* ---------- SQL PREPARE ---------- */
if ($profilePath) {

    $sql = "UPDATE users 
            SET full_name=?, nickname=?, birth_date=?, mbti=?, likes=?, dislikes=?, profile_picture=? 
            WHERE id=?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssssi",
        $full_name,
        $nickname,
        $birth_date,
        $mbti,
        $likes,
        $dislikes,
        $profilePath,
        $userId
    );

} else {

    $sql = "UPDATE users 
            SET full_name=?, nickname=?, birth_date=?, mbti=?, likes=?, dislikes=? 
            WHERE id=?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssssi",
        $full_name,
        $nickname,
        $birth_date,
        $mbti,
        $likes,
        $dislikes,
        $userId
    );
}

/* ---------- EXECUTE ---------- */
if ($stmt->execute()) {
    log_security_event('Profile updated successfully', ['user_id' => $userId]);
} else {
    log_security_event('Database error in profile update', ['user_id' => $userId, 'error' => $stmt->error]);
}

$stmt->close();

header("Location: editProfile.php?id=$userId&success=1");
exit();
