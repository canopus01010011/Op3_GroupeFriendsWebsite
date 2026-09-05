<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/security.php';
secure_session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Apply rate limiting for login attempts
    $client_ip = get_client_ip();
    $max_attempts = (int) EnvLoader::get('RATE_LIMIT_MAX_ATTEMPTS', 5);
    $time_window = (int) EnvLoader::get('RATE_LIMIT_TIME_WINDOW', 900);
    
    if (!rate_limit($client_ip, $max_attempts, $time_window)) {
        // Log the rate limit violation
        log_security_event('Login rate limit exceeded', ['ip' => $client_ip]);
        
        $rate_info = rate_limit_info($client_ip, $time_window);
        $wait_time = ceil(($rate_info['reset_time'] - time()) / 60);
        
        header("Location: index.php?error=rate_limit&wait=" . $wait_time);
        exit();
    }
    
    $member = sanitize_input($_POST['member'], 50);
    $password = $_POST['password'];
    
    // Check for attack patterns
    if (detect_attack_patterns($member) || detect_attack_patterns($password)) {
        log_security_event('Attack pattern detected in login', ['ip' => $client_ip, 'username' => $member]);
        header("Location: index.php?error=invalid");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE LOWER(username) = LOWER(?)");
    $stmt->bind_param("s", $member);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $hash);
        $stmt->fetch();

        if (password_verify($password, $hash)) {
            // Clear rate limit on successful login
            clear_rate_limit($client_ip);
            
            $_SESSION['user'] = $member;
            $_SESSION['user_id'] = $user_id;
            $_SESSION['created'] = time(); // For session regeneration
            
            log_security_event('Successful login', ['user_id' => $user_id, 'ip' => $client_ip]);
            
            header("Location: homePage.php");
            exit();
        } else {
            log_security_event('Failed login attempt', ['ip' => $client_ip, 'username' => $member]);
        }
    } else {
        log_security_event('Failed login attempt - user not found', ['ip' => $client_ip, 'username' => $member]);
    }

    header("Location: index.php?error=invalid");
    exit();
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OP3G</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="icone.jpg">

</head>
<div class="pirate-background" aria-hidden="true">

    <!-- Moon -->
    <div class="moon"></div>

    <!-- Moving clouds -->
    <div class="cloud cloud-1"></div>
    <div class="cloud cloud-2"></div>
    <div class="cloud cloud-3"></div>

    <!-- Fog -->
    <div class="fog fog-1"></div>
    <div class="fog fog-2"></div>

    <!-- Ocean waves -->
    <div class="ocean">
        <div class="wave wave-1"></div>
        <div class="wave wave-2"></div>
        <div class="wave wave-3"></div>
    </div>

    <!-- Pirate ship -->
    <div class="pirate-ship">
        <div class="ship-mast"></div>
        <div class="ship-flag">☠</div>
        <div class="ship-sail sail-left"></div>
        <div class="ship-sail sail-right"></div>
        <div class="ship-hull"></div>
    </div>

    <!-- Floating embers -->
    <div class="embers">
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
    </div>

</div>
<body>
    <div id="DIV1">
        <img src="logo.png" alt="One Piece Logo" id="logo">
        <h1>Welcome to One Piece 3amek Website</h1>
        <p>This website was created exclusively for the members of the OP3 group</p>
        <p><strong>NO STRANGERS ALLOWED HERE</strong></p>
        <form action="index.php" method="post">
            <label for="member">Member</label>
            <input type="text" name="member" id="member">
        
            <label for="password">Password</label>
            <input type="password" name="password" id="password">
        
            <button type="submit">Submit</button>
            <button type="reset">Reset</button>

        </form>
        
        <p id="errorMessage" style="color: #FF4C4C; display: none;">Invalid credentials! Try again.</p>
        <p id="rateLimitMessage" style="color: #FF4C4C; display: none;"></p>
           </div>

    <script>
      const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('error')) {
            const errorType = urlParams.get('error');
            if (errorType === 'rate_limit') {
                const waitMinutes = urlParams.get('wait');
                document.getElementById('rateLimitMessage').textContent = 
                    `Too many login attempts. Please wait ${waitMinutes} minutes before trying again.`;
                document.getElementById('rateLimitMessage').style.display = 'block';
                document.getElementById('errorMessage').style.display = 'none';
            } else {
                document.getElementById('errorMessage').style.display = 'block';
            }
        }

    </script>
      
</body>

</html>