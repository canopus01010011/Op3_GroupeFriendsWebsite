<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

// Rate limiting for content addition
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "add_movie_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 10, 3600)) { // 10 additions per hour
    log_security_event('Movie addition rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: moviePage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'add_movie']);
        die("Invalid CSRF token.");
    }
    
    $title = sanitize_input($_POST['title'] ?? '', 200);
    $member = sanitize_input($_POST['member'] ?? '', 50);
    $category = sanitize_input($_POST['category'] ?? '', 100);
    $user_id = $_SESSION['user_id'];

    if (empty($title) || empty($member) || empty($category)) {
        die("All fields are required.");
    }
    
    // Check for attack patterns
    if (detect_attack_patterns($title) || detect_attack_patterns($member) || detect_attack_patterns($category)) {
        log_security_event('Attack pattern detected in movie addition', ['user_id' => $user_id]);
        die("Invalid input detected.");
    }

    $stmt = $conn->prepare("INSERT INTO movies (title, member, category, user_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $title, $member, $category, $user_id);

    if ($stmt->execute()) {
        log_security_event('Movie added successfully', ['user_id' => $user_id, 'title' => $title]);
        header("Location: moviePage.php");
        exit();
    } else {
        log_security_event('Database error in movie addition', ['user_id' => $user_id, 'error' => $stmt->error]);
        echo "Error: " . $stmt->error;
    }
}
?>
