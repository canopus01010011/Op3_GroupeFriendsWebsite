<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

// Validate CSRF token
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'] ?? 'unknown', 'action' => 'edit_movie']);
    die("Invalid CSRF token.");
}

// Rate limiting for edits
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "edit_movie_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 20, 3600)) { // 20 edits per hour
    log_security_event('Movie edit rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: moviePage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize_input($_POST['title'] ?? '', 200);
    
    // Validate inputs
    if (!validate_int($id, 1, PHP_INT_MAX) || empty($title)) {
        log_security_event('Invalid movie edit parameters', ['user_id' => $user_id, 'id' => $id]);
        header("Location: moviePage.php?error=invalid");
        exit();
    }
    
    // Check for attack patterns
    if (detect_attack_patterns($title)) {
        log_security_event('Attack pattern detected in movie edit', ['user_id' => $user_id]);
        header("Location: moviePage.php?error=invalid");
        exit();
    }
    
    // Verify ownership
    $stmt = $conn->prepare("SELECT user_id FROM movies WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($owner_id);
    $stmt->fetch();
    $stmt->close();
    
    if ($owner_id == $user_id) {
        $stmt = $conn->prepare("UPDATE movies SET title=? WHERE id=?");
        $stmt->bind_param("si", $title, $id);
        $stmt->execute();
        
        log_security_event('Movie edited successfully', ['user_id' => $user_id, 'movie_id' => $id]);
    } else {
        log_security_event('Unauthorized movie edit attempt', ['user_id' => $user_id, 'movie_id' => $id, 'owner_id' => $owner_id]);
    }
}

header("Location: moviePage.php");
exit();
?>