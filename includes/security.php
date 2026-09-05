<?php
/**
 * Comprehensive Security Library
 * Provides rate limiting, input sanitization, CSRF protection, and security utilities
 */

// Prevent direct access
if (!defined('SECURITY_INCLUDED')) {
    define('SECURITY_INCLUDED', true);
}

/**
 * Secure session start with security enhancements
 */
function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        session_start();
    }
    
    // Regenerate session ID periodically to prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

/**
 * Rate limiting implementation
 * @param string $identifier Unique identifier (IP, user_id, etc.)
 * @param int $max_attempts Maximum allowed attempts
 * @param int $time_window Time window in seconds
 * @return bool True if request is allowed, false otherwise
 */
function rate_limit($identifier, $max_attempts = 5, $time_window = 900) {
    $rate_file = __DIR__ . '/../rate_limits/' . md5($identifier) . '.json';
    $rate_dir = dirname($rate_file);
    
    // Create directory if it doesn't exist
    if (!is_dir($rate_dir)) {
        mkdir($rate_dir, 0755, true);
    }
    
    $current_time = time();
    $attempts = [];
    
    // Load existing attempts
    if (file_exists($rate_file)) {
        $data = json_decode(file_get_contents($rate_file), true);
        if ($data) {
            $attempts = $data['attempts'] ?? [];
        }
    }
    
    // Remove old attempts outside time window
    $attempts = array_filter($attempts, function($timestamp) use ($current_time, $time_window) {
        return ($current_time - $timestamp) < $time_window;
    });
    
    // Check if limit exceeded
    if (count($attempts) >= $max_attempts) {
        return false;
    }
    
    // Add current attempt
    $attempts[] = $current_time;
    
    // Save attempts
    file_put_contents($rate_file, json_encode(['attempts' => $attempts]), LOCK_EX);
    
    return true;
}

/**
 * Get rate limit remaining attempts and reset time
 * @param string $identifier Unique identifier
 * @param int $time_window Time window in seconds
 * @return array Info about remaining attempts and reset time
 */
function rate_limit_info($identifier, $time_window = 900) {
    $rate_file = __DIR__ . '/../rate_limits/' . md5($identifier) . '.json';
    
    if (!file_exists($rate_file)) {
        return ['remaining' => 5, 'reset_time' => time() + $time_window];
    }
    
    $data = json_decode(file_get_contents($rate_file), true);
    $attempts = $data['attempts'] ?? [];
    $current_time = time();
    
    // Remove old attempts
    $attempts = array_filter($attempts, function($timestamp) use ($current_time, $time_window) {
        return ($current_time - $timestamp) < $time_window;
    });
    
    if (empty($attempts)) {
        return ['remaining' => 5, 'reset_time' => time() + $time_window];
    }
    
    $oldest_attempt = min($attempts);
    $reset_time = $oldest_attempt + $time_window;
    
    return [
        'remaining' => max(0, 5 - count($attempts)),
        'reset_time' => $reset_time
    ];
}

/**
 * Clear rate limit for a specific identifier
 * @param string $identifier Unique identifier
 */
function clear_rate_limit($identifier) {
    $rate_file = __DIR__ . '/../rate_limits/' . md5($identifier) . '.json';
    if (file_exists($rate_file)) {
        unlink($rate_file);
    }
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token Token to validate
 * @return bool True if valid, false otherwise
 */
function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    // Use hash_equals to prevent timing attacks
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input string
 * @param string $input Input to sanitize
 * @param int $max_length Maximum allowed length
 * @return string Sanitized input
 */
function sanitize_input($input, $max_length = 1000) {
    if (!is_string($input)) {
        return '';
    }
    
    // Trim whitespace
    $input = trim($input);
    
    // Check length
    if (strlen($input) > $max_length) {
        return '';
    }
    
    // Remove null bytes
    $input = str_replace("\0", '', $input);
    
    // Basic HTML entity encoding
    $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    return $input;
}

/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL format
 * @param string $url URL to validate
 * @return bool True if valid, false otherwise
 */
function validate_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Validate integer input
 * @param mixed $input Input to validate
 * @param int $min Minimum value
 * @param int $max Maximum value
 * @return bool True if valid, false otherwise
 */
function validate_int($input, $min = PHP_INT_MIN, $max = PHP_INT_MAX) {
    if (!is_numeric($input)) {
        return false;
    }
    
    $int_val = (int) $input;
    return $int_val >= $min && $int_val <= $max;
}

/**
 * Validate date format
 * @param string $date Date string to validate
 * @param string $format Expected format (default: Y-m-d)
 * @return bool True if valid, false otherwise
 */
function validate_date($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Secure file upload validation
 * @param array $file $_FILES array element
 * @param array $allowed_types Allowed MIME types
 * @param int $max_size Maximum file size in bytes
 * @return array Result with success status and error message
 */
function validate_file_upload($file, $allowed_types = [], $max_size = 5242880) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File too large'];
    }
    
    // Check file type using MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!empty($allowed_types) && !in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }
    
    // Check file extension matches MIME type
    $allowed_extensions = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'application/pdf' => ['pdf'],
        'application/zip' => ['zip'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx']
    ];
    
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (isset($allowed_extensions[$mime_type]) && !in_array($file_ext, $allowed_extensions[$mime_type])) {
        return ['success' => false, 'error' => 'File extension does not match content'];
    }
    
    return ['success' => true, 'mime_type' => $mime_type];
}

/**
 * Generate secure random filename
 * @param string $original_name Original filename
 * @return string Secure random filename
 */
function generate_secure_filename($original_name) {
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $random_name = bin2hex(random_bytes(16));
    return $random_name . '.' . $extension;
}

/**
 * Get client IP address securely
 * @return string IP address
 */
function get_client_ip() {
    $ip = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    // Validate IP
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    
    return '0.0.0.0';
}

/**
 * Check if user is authenticated
 * @return bool True if authenticated, false otherwise
 */
function is_authenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require authentication - redirect if not logged in
 */
function require_authentication() {
    if (!is_authenticated()) {
        header("Location: index.php?error=1");
        exit();
    }
}

function set_security_headers() {
    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header(
        "Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://w.soundcloud.com; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
        "font-src 'self' https://fonts.gstatic.com; " .
        "img-src 'self' data: blob: https://*.giphy.com https://media.tenor.com; " .
        "media-src 'self' blob:; " .
        "connect-src 'self' https://api.giphy.com https://*.giphy.com; " .
        "frame-src https://w.soundcloud.com;"
    );
}

/**
 * Log security events
 * @param string $event Event description
 * @param array $context Additional context
 */
function log_security_event($event, $context = []) {
    $log_file = __DIR__ . '/../security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = get_client_ip();
    $user_id = $_SESSION['user_id'] ?? 'anonymous';
    
    $log_entry = sprintf(
        "[%s] IP: %s | User: %s | Event: %s | Context: %s\n",
        $timestamp,
        $ip,
        $user_id,
        $event,
        json_encode($context)
    );
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Check for common attack patterns in input
 * @param string $input Input to check
 * @return bool True if suspicious patterns found, false otherwise
 */
function detect_attack_patterns($input) {
    $patterns = [
        '/<script\b[^>]*>(.*?)<\/script>/is',
        '/javascript:/i',
        '/on\w+\s*=/i',  // Event handlers like onclick=
        '/<iframe\b[^>]*>(.*?)<\/iframe>/is',
        '/<object\b[^>]*>(.*?)<\/object>/is',
        '/<embed\b[^>]*>/is',
        '/eval\s*\(/i',
        '/expression\s*\(/i',
        '/union\s+select/i',
        '/drop\s+table/i',
        '/delete\s+from/i',
        '/insert\s+into/i',
        '/update\s+\w+\s+set/i',
        '/--/',
        '/\/\*/',
        '/\*\//',
        '/;/',
        '/\bexec\s*\(/i',
        '/\bsystem\s*\(/i',
        '/\bpassthru\s*\(/i',
        '/\bshell_exec\s*\(/i'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Clean up old rate limit files (run periodically)
 * @param int $max_age Maximum age in seconds
 */
function cleanup_rate_limits($max_age = 86400) {
    $rate_dir = __DIR__ . '/../rate_limits/';
    if (!is_dir($rate_dir)) {
        return;
    }
    
    $current_time = time();
    foreach (glob($rate_dir . '*.json') as $file) {
        if ($current_time - filemtime($file) > $max_age) {
            unlink($file);
        }
    }
}


function validate_any_file_upload($file, $max_size = 52428800) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error'];
    }
 
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File too large'];
    }
 
    // Extensions that could run code server-side or client-side.
    $blocked_ext = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'pht',
        'exe', 'bat', 'cmd', 'msi', 'com', 'scr', 'vbs', 'vbe',
        'js', 'jse', 'jar', 'ps1', 'psm1', 'py', 'pl', 'cgi',
        'sh', 'bash', 'htaccess', 'htpasswd', 'dll', 'so', 'wsf'
    ];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $blocked_ext, true)) {
        return ['success' => false, 'error' => 'That file type isn\'t allowed'];
    }
 
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
 
    $blocked_mime = [
        'application/x-msdownload', 'application/x-sh', 'application/x-php',
        'text/x-php', 'application/x-httpd-php', 'application/x-executable',
        'application/x-elf', 'application/x-mach-binary'
    ];
    if (in_array($mime, $blocked_mime, true)) {
        return ['success' => false, 'error' => 'That file type isn\'t allowed'];
    }
 
    return ['success' => true, 'mime_type' => $mime];
}

/**
 * Writes a .htaccess into an upload folder that blocks script execution.
 * Call this right after mkdir()'ing a brand-new upload directory so newly
 * created folders (chat_uploads/, stickers/, sounds/) get the same
 * "no PHP execution" protection the security audit already applied to the
 * folders that existed at the time.
 */
function harden_upload_dir($dir) {
    $htaccess = rtrim($dir, '/') . '/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "php_flag engine off\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
    }
}
 
/**
 * Formats a byte count as a short human string. Used when rendering
 * file-type chat messages.
 */
function format_file_size($bytes) {
    $bytes = (int) $bytes;
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
 
?>