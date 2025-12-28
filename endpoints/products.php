<?php
/**
 * Zapach International - Products Endpoint
 * 
 * GET /api/products?category=<category-slug>
 * 
 * Fetches products from Google Sheets based on category.
 * Equivalent to src/pages/api/products.ts
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/google-sheets.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

// Get category from query parameters
$category = $_GET['category'] ?? null;

if (empty($category) || !is_string($category)) {
    errorResponse('Category parameter is required', 400);
}

// Validate category and get sheet name
$sheetName = CATEGORY_SHEET_MAP[$category] ?? null;

if ($sheetName === null) {
    errorResponse('Invalid category', 400);
}

try {
    $products = fetchProductsFromSheet($sheetName);
    jsonResponse($products);
} catch (Exception $e) {
    error_log('Error fetching products: ' . $e->getMessage());
    errorResponse('Failed to fetch products', 500);
}
