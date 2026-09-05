<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

// SECURITY FIX: this endpoint previously had NO auth check at all — anyone
// (logged in or not) could POST a game_id and delete crew score data.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo "Unauthorized";
    exit();
}

// SECURITY FIX: CSRF token was never checked.
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'], 'action' => 'delete_game']);
    http_response_code(403);
    echo "Invalid CSRF token.";
    exit();
}

$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "delete_game_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 20, 3600)) { // 20 deletions per hour
    log_security_event('Game deletion rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    http_response_code(429);
    echo "Too many requests.";
    exit();
}

if (isset($_POST['game_id']) && validate_int($_POST['game_id'], 1, PHP_INT_MAX)) {
    $gameId = (int) $_POST['game_id'];
    $stmt = $conn->prepare("DELETE FROM games WHERE game_id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        log_security_event('Game deleted successfully', ['user_id' => $user_id, 'game_id' => $gameId]);
        echo "Deleted";
    } else {
        echo "Error";
    }
    $stmt->close();
} else {
    echo "Invalid request";
}
?>
