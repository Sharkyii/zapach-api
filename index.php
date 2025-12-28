<?php
/**
 * Zapach International - PHP Backend Router
 * 
 * Main entry point that routes requests to appropriate endpoints.
 * Deployed on shared hosting (Apache + PHP).
 */

require_once __DIR__ . '/config.php';

// Get the request URI and method
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Parse the path (remove query string and base path)
$path = parse_url($requestUri, PHP_URL_PATH);

// Remove trailing slash
$path = rtrim($path, '/');

// Extract API route (handle both /api/endpoint and /endpoint formats)
if (preg_match('#^(/api)?/(.+)$#', $path, $matches)) {
    $endpoint = $matches[2];
} else {
    $endpoint = '';
}

// Route to appropriate endpoint handler
switch ($endpoint) {
    case 'chatbot':
        require_once __DIR__ . '/endpoints/chatbot.php';
        break;
        
    case 'inquiry':
        require_once __DIR__ . '/endpoints/inquiry.php';
        break;
        
    case 'products':
        require_once __DIR__ . '/endpoints/products.php';
        break;
        
    case '':
    case 'health':
        // Health check endpoint
        echo json_encode([
            'status' => 'ok',
            'message' => 'Zapach International API',
            'version' => '1.0.0',
            'endpoints' => [
                'POST /api/chatbot' => 'AI Chatbot',
                'POST /api/inquiry' => 'Product Inquiry/Complaint',
                'GET /api/products' => 'Product Listing'
            ]
        ]);
        break;
        
    default:
        http_response_code(404);
        echo json_encode([
            'error' => 'Endpoint not found',
            'path' => $path
        ]);
        break;
}
