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
    log_security_event('CSRF token validation failed', ['user_id' => $_SESSION['user_id'] ?? 'unknown', 'action' => 'edit_game']);
    die("Invalid CSRF token.");
}

// Rate limiting for edits
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "edit_game_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 20, 3600)) { // 20 edits per hour
    log_security_event('Game edit rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: gamesPage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['game_id'] ?? 0);
    $name = sanitize_input($_POST['game_name'] ?? '', 200);
    
    // Validate inputs
    if (!validate_int($id, 1, PHP_INT_MAX) || empty($name)) {
        log_security_event('Invalid game edit parameters', ['user_id' => $user_id, 'id' => $id]);
        header("Location: gamesPage.php?error=invalid");
        exit();
    }
    
    // Check for attack patterns
    if (detect_attack_patterns($name)) {
        log_security_event('Attack pattern detected in game edit', ['user_id' => $user_id]);
        header("Location: gamesPage.php?error=invalid");
        exit();
    }
    
    // Validate scores as integers
    $souheil = validate_int($_POST['souheil'] ?? 0, 0, 1000) ? (int)$_POST['souheil'] : 0;
    $lilya = validate_int($_POST['lilya'] ?? 0, 0, 1000) ? (int)$_POST['lilya'] : 0;
    $nazim = validate_int($_POST['nazim'] ?? 0, 0, 1000) ? (int)$_POST['nazim'] : 0;
    $soumaya = validate_int($_POST['soumaya'] ?? 0, 0, 1000) ? (int)$_POST['soumaya'] : 0;
    $younesd = validate_int($_POST['younesd'] ?? 0, 0, 1000) ? (int)$_POST['younesd'] : 0;
    $wassim = validate_int($_POST['wassim'] ?? 0, 0, 1000) ? (int)$_POST['wassim'] : 0;
    $younes0 = validate_int($_POST['younes0'] ?? 0, 0, 1000) ? (int)$_POST['younes0'] : 0;

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("UPDATE games SET 
        game_name=?,
        souheil_score=?,
        lilya_score=?,
        nazim_score=?,
        soumeya_score=?,
        younesd_score=?,
        wassim_score=?,
        younes0_score=?
        WHERE game_id=?
    ");
    $stmt->bind_param("siiiiiiii", $name, $souheil, $lilya, $nazim, $soumaya, $younesd, $wassim, $younes0, $id);
    $stmt->execute();
    $stmt->close();
    
    log_security_event('Game edited successfully', ['user_id' => $user_id, 'game_id' => $id]);
}

header("Location: gamesPage.php");
exit();
?>
