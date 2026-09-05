<?php
require_once __DIR__ . '/includes/security.php';
secure_session_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=1");
    exit();
}

// Rate limiting for game addition
$client_ip = get_client_ip();
$user_id = $_SESSION['user_id'];
$identifier = "add_game_{$user_id}_{$client_ip}";

if (!rate_limit($identifier, 10, 3600)) { // 10 additions per hour
    log_security_event('Game addition rate limit exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    header("Location: gamesPage.php?error=rate_limit");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        log_security_event('CSRF token validation failed', ['user_id' => $user_id, 'action' => 'add_game']);
        die("Invalid CSRF token.");
    }
    
    // Sanitize and validate inputs
    $name = sanitize_input($_POST['game_name'] ?? '', 200);
    
    // Validate scores as integers
    $souheil = validate_int($_POST['souheil'] ?? 0, 0, 1000) ? (int)$_POST['souheil'] : 0;
    $lilya = validate_int($_POST['lilya'] ?? 0, 0, 1000) ? (int)$_POST['lilya'] : 0;
    $nazim = validate_int($_POST['nazim'] ?? 0, 0, 1000) ? (int)$_POST['nazim'] : 0;
    $soumaya = validate_int($_POST['soumaya'] ?? 0, 0, 1000) ? (int)$_POST['soumaya'] : 0;
    $younesd = validate_int($_POST['younesd'] ?? 0, 0, 1000) ? (int)$_POST['younesd'] : 0;
    $wassim = validate_int($_POST['wassim'] ?? 0, 0, 1000) ? (int)$_POST['wassim'] : 0;
    $younes0 = validate_int($_POST['younes0'] ?? 0, 0, 1000) ? (int)$_POST['younes0'] : 0;

    if (empty($name)) {
        die("Game name is required.");
    }
    
    // Check for attack patterns
    if (detect_attack_patterns($name)) {
        log_security_event('Attack pattern detected in game addition', ['user_id' => $user_id]);
        die("Invalid input detected.");
    }

    // Use prepared statement to prevent SQL injection
    $sql = "INSERT INTO games (game_name, souheil_score, lilya_score, nazim_score, soumeya_score, younesd_score, wassim_score, younes0_score)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siiiiiii", $name, $souheil, $lilya, $nazim, $soumaya, $younesd, $wassim, $younes0);

    if ($stmt->execute()) {
        log_security_event('Game added successfully', ['user_id' => $user_id, 'game_name' => $name]);
        echo "New game added successfully";
    } else {
        log_security_event('Database error in game addition', ['user_id' => $user_id, 'error' => $stmt->error]);
        echo "Error: " . $stmt->error;
    }
    
    $stmt->close();
    
    // header("Location: gamesPage.php");
    // exit();
} else {
    log_security_event('Unauthorized game addition attempt', ['ip' => get_client_ip()]);
    echo "Access denied — you must submit the form.";
}
?>
