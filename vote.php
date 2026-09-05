<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// SECURITY FIX: voting previously happened via plain GET links
// (vote.php?id=5&vote=yes), so anyone could forge a vote for you by
// getting you to load a link/image — a CSRF token on a GET request
// doesn't stop that. Voting is now POST-only with a required CSRF token,
// submitted from a real <form> in suggestionsPage.php.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: suggestionsPage.php?error=invalid");
    exit();
}

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'] ?? 'unknown', 'action' => 'vote']);
    header("Location: suggestionsPage.php?error=invalid");
    exit();
}

// Rate limiting for voting
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "vote_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 30, 3600)) { // 30 votes per hour
    log_security_event('Voting rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: suggestionsPage.php?error=rate_limit");
    exit();
}

// Validate and sanitize input
$suggestion_id = intval($_POST['id'] ?? 0);
$vote = sanitize_input($_POST['vote'] ?? '', 10);

// Validate inputs — whitelist the exact allowed values instead of just
// checking "not empty" like the old GET version did.
if (!validate_int($suggestion_id, 1, PHP_INT_MAX) || !in_array($vote, ['yes', 'no'], true)) {
    log_security_event('Invalid vote parameters', ['user_id' => $user_id, 'suggestion_id' => $suggestion_id]);
    header("Location: suggestionsPage.php?error=invalid");
    exit();
}

// prevent duplicate votes
$stmt = $conn->prepare("SELECT * FROM votes WHERE suggestion_id = ? AND user_id = ?");
$stmt->bind_param("ii", $suggestion_id, $user_id);
$stmt->execute();
$check = $stmt->get_result();

if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO votes (suggestion_id, user_id, vote) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $suggestion_id, $user_id, $vote);
    $stmt->execute();
    $stmt->close();

    log_security_event('Vote cast successfully', ['user_id' => $user_id, 'suggestion_id' => $suggestion_id, 'vote' => $vote]);
} else {
    log_security_event('Duplicate vote attempt prevented', ['user_id' => $user_id, 'suggestion_id' => $suggestion_id]);
}

// Redirect back to suggestions page
header("Location: suggestionsPage.php");
exit();
?>