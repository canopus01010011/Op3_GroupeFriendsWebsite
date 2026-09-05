<?php
/**
 * Environment Configuration Loader
 * Loads environment variables from .env file
 */

class EnvLoader {
    private static $loaded = false;
    
    /**
     * Load environment variables from .env file
     * @param string $path Path to .env file
     */
    public static function load($path = null) {
        if (self::$loaded) {
            return;
        }
        
        if ($path === null) {
            $path = dirname(__DIR__) . '/.env';
        }
        
        if (!file_exists($path)) {
            // Try .env.example if .env doesn't exist
            $example_path = dirname(__DIR__) . '/.env.example';
            if (file_exists($example_path)) {
                // For development, you can copy .env.example to .env
                // In production, .env should exist
                error_log('.env file not found. Please create it from .env.example');
            }
            return;
        }
        
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            
            // Parse KEY=VALUE
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remove quotes if present
                if (preg_match('/^(["\'])(.*)\1$/', $value, $matches)) {
                    $value = $matches[2];
                }
                
                // Set environment variable
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
        
        self::$loaded = true;
    }
    
    /**
     * Get environment variable
     * @param string $key Variable name
     * @param mixed $default Default value if not found
     * @return mixed Environment variable value or default
     */
    public static function get($key, $default = null) {
        self::load();
        return $_ENV[$key] ?? getenv($key) ?? $default;
    }
    
    /**
     * Check if environment variable exists
     * @param string $key Variable name
     * @return bool True if exists, false otherwise
     */
    public static function has($key) {
        self::load();
        return isset($_ENV[$key]) || getenv($key) !== false;
    }
}

// Auto-load on include
EnvLoader::load();