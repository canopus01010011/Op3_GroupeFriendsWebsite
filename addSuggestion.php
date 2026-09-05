<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: previously had no isset($_SESSION['user']) check at all —
// $_SESSION['user_id'] was used directly, which would either throw a
// notice/insert NULL or (worse) rely on client trust.
if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "add_suggestion_{$user_id}_{$client_ip}";

// SECURITY FIX: no rate limiting previously — a logged-in user could spam
// the suggestions table without limit.
if (!rate_limit($identifier, 10, 3600)) { // 10 suggestions per hour
    log_security_event('Suggestion addition rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: suggestionsPage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY FIX: no CSRF check previously.
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'add_suggestion']);
        die("Invalid CSRF token.");
    }

    // SECURITY FIX: raw trim() only, no length cap, no attack-pattern check.
    $title = sanitize_input($_POST['title'] ?? '', 150);
    $desc  = sanitize_input($_POST['description'] ?? '', 2000);

    if (empty($title)) {
        die("A title is required.");
    }

    if (detect_attack_patterns($title) || detect_attack_patterns($desc)) {
        log_security_event('Attack pattern detected in suggestion', ['user_id' => $user_id]);
        die("Invalid input detected.");
    }

    $stmt = $conn->prepare("INSERT INTO suggestions (title, description, created_by) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $title, $desc, $user_id);

    if ($stmt->execute()) {
        log_security_event('Suggestion added successfully', ['user_id' => $user_id]);
    } else {
        log_security_event('Database error adding suggestion', ['user_id' => $user_id, 'error' => $stmt->error]);
    }
    $stmt->close();

    header("Location: suggestionsPage.php");
    exit();
}

header("Location: suggestionsPage.php");
exit();
?>
