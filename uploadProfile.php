<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit();
}

// Rate limiting for profile uploads
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "profile_upload_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 5, 3600)) { // 5 uploads per hour
    log_security_event('Profile upload rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: profilePage.php?error=rate_limit");
    exit();
}

if (isset($_FILES['profile_picture'])) {
  $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  $max_size = (int) EnvLoader::get('MAX_FILE_SIZE', 5242880);
  
  $validation = validate_file_upload($_FILES['profile_picture'], $allowedTypes, $max_size);
  
  if (!$validation['success']) {
      log_security_event('Invalid profile picture upload', ['user_id' => $user_id, 'error' => $validation['error']]);
      header("Location: profilePage.php?error=invalid_file");
      exit();
  }
  
  $tmpName = $_FILES['profile_picture']['tmp_name'];
  $newName = generate_secure_filename($_FILES['profile_picture']['name']);
  $folder = "profiles/" . $newName;

    if (move_uploaded_file($tmpName, $folder)) {
      $user_id = $_SESSION['user_id'];
     $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
$stmt->bind_param("si", $newName, $user_id);

if (!$stmt->execute()) {
    log_security_event('Database error in profile update', ['user_id' => $user_id, 'error' => $stmt->error]);
    die("Database error: " . $stmt->error);
}

$stmt->close();
log_security_event('Profile picture updated', ['user_id' => $user_id]);
header("Location: profilePage.php?success=1");
exit();

    } else {
      log_security_event('Failed to move uploaded profile picture', ['user_id' => $user_id]);
      header("Location: profilePage.php?error=upload_failed");
      exit();
    }
}
?>
