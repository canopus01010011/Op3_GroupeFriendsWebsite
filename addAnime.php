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
$identifier = "add_anime_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 10, 3600)) { // 10 additions per hour
    log_security_event('Anime addition rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: animePage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'add_anime']);
        die("Invalid CSRF token.");
    }
    
    $title = sanitize_input($_POST['title'], 200);
    $category = sanitize_input($_POST['category'], 100);

    if (empty($title) || empty($category)) {
        die("All fields are required.");
    }
    
    // Check for attack patterns
    if (detect_attack_patterns($title) || detect_attack_patterns($category)) {
        log_security_event('Attack pattern detected in anime addition', ['user_id' => $user_id]);
        die("Invalid input detected.");
    }

    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($member);
    $stmt->fetch();
    $stmt->close();

    if (!$member) {
        die("User not found.");
    }

    $stmt = $conn->prepare("INSERT INTO anime (title, category, member, user_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $title, $category, $member, $user_id);

    if ($stmt->execute()) {
        log_security_event('Anime added successfully', ['user_id' => $user_id, 'title' => $title]);
        header("Location: animePage.php");
        exit();
    } else {
        log_security_event('Database error in anime addition', ['user_id' => $user_id, 'error' => $stmt->error]);
        echo "Error: " . $stmt->error;
    }
}
?>
