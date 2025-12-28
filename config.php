<?php
/**
 * Zapach International - PHP Backend Configuration
 * 
 * Environment variable loader with fallback support.
 * For shared hosting: set values directly or use .env file.
 */

// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// CORS Headers - Allow frontend to access API
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

/**
 * Load environment variables from .env file if it exists
 */
function loadEnvFile() {
    $envFile = __DIR__ . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) continue;
            
            // Parse KEY=value
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remove quotes if present
                $value = trim($value, '"\'');
                
                // Set as environment variable
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
}

// Load .env file
loadEnvFile();

/**
 * Get environment variable with fallback
 */
function env(string $key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        $value = $_ENV[$key] ?? $default;
    }
    return $value;
}

// Configuration constants
define('GROQ_API_KEY', env('GROQ_API_KEY', ''));
define('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions');
define('GROQ_MODEL', 'llama-3.3-70b-versatile');

define('GOOGLE_SHEET_ID', env('NEXT_PUBLIC_GOOGLE_SHEET_ID', env('GOOGLE_SHEET_ID', '')));
define('GOOGLE_APPS_SCRIPT_URL', env('GOOGLE_APPS_SCRIPT_URL', ''));

define('BREVO_API_KEY', env('BREVO_API_KEY', ''));
define('BREVO_API_URL', 'https://api.brevo.com/v3/smtp/email');
define('COMPANY_EMAIL', env('COMPANY_EMAIL', 'info@zapachinternational.com'));

define('BASE_URL', env('NEXT_PUBLIC_BASE_URL', env('BASE_URL', '')));

// Category to Sheet Name mapping
define('CATEGORY_SHEET_MAP', [
    'essential-oils' => 'Essential_Oils',
    'oleoresins' => 'Oleoresins',
    'flavours' => 'Flavours',
    'fragrances' => 'Fragrances',
    'carrier-oils' => 'Carrier_Oils',
    'natural-powders' => 'Natural_Powders',
]);
