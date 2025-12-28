<?php
/**
 * Zapach International - Google Sheets Utility
 * 
 * Fetches and parses products from Google Sheets CSV export.
 * Equivalent to src/utils/googleSheets.ts
 */

/**
 * Fetch products from a specific sheet tab in the Google Sheet
 * Uses public CSV export URL (sheet must be publicly viewable)
 */
function fetchProductsFromSheet(string $sheetName): array {
    $sheetId = GOOGLE_SHEET_ID;
    
    if (empty($sheetId)) {
        error_log('Google Sheet ID not configured');
        return [];
    }
    
    try {
        $url = sprintf(
            'https://docs.google.com/spreadsheets/d/%s/gviz/tq?tqx=out:csv&sheet=%s',
            $sheetId,
            urlencode($sheetName)
        );
        
        $csvText = @file_get_contents($url);
        
        if ($csvText === false) {
            // Try with cURL as fallback
            $result = curlGet($url);
            if (!$result['success']) {
                throw new Exception('Failed to fetch sheet: ' . $result['error']);
            }
            $csvText = $result['response'];
        }
        
        return parseCSVToProducts($csvText);
    } catch (Exception $e) {
        error_log("Error fetching products from sheet $sheetName: " . $e->getMessage());
        return [];
    }
}

/**
 * Parse CSV text into Product array
 * Expected columns: Product Name, Price, Currency, Unit, CAS No, Features, 
 *                   Product Type, Purity, Shelf Life, Delivery Time, Image URL, 
 *                   Safe To Use, Available
 */
function parseCSVToProducts(string $csvText): array {
    $lines = array_filter(explode("\n", $csvText), function($line) {
        return trim($line) !== '';
    });
    
    if (count($lines) <= 1) {
        return []; // Only header or empty
    }
    
    $products = [];
    
    // Skip header row (index 0)
    for ($i = 1; $i < count($lines); $i++) {
        $values = parseCSVLine($lines[$i]);
        
        if (count($values) < 13) continue; // Skip incomplete rows
        
        $product = [
            'name' => cleanValue($values[0]),
            'price' => floatval(cleanValue($values[1])) ?: 0,
            'currency' => cleanValue($values[2]) ?: 'INR',
            'unit' => cleanValue($values[3]) ?: 'Kilograms',
            'casNo' => cleanValue($values[4]),
            'features' => array_filter(array_map('trim', explode(';', cleanValue($values[5])))),
            'productType' => cleanValue($values[6]),
            'purity' => cleanValue($values[7]),
            'shelfLife' => cleanValue($values[8]),
            'deliveryTime' => cleanValue($values[9]),
            'imageUrl' => formatImageUrl(cleanValue($values[10])),
            'safeToUse' => strtolower(cleanValue($values[11])) === 'yes',
            'available' => strtolower(cleanValue($values[12])) === 'yes',
        ];
        
        if (!empty($product['name'])) {
            $products[] = $product;
        }
    }
    
    return $products;
}

/**
 * Format image URL to handle Google Drive sharing links
 */
function formatImageUrl(string $url): string {
    if (empty($url)) return '';
    
    // Handle Google Drive sharing links
    if (preg_match('/\/(?:d|file\/d|open\?id=)\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return 'https://lh3.googleusercontent.com/u/0/d/' . $matches[1];
    }
    
    return $url;
}

/**
 * Parse a single CSV line, handling quoted values
 */
function parseCSVLine(string $line): array {
    $result = [];
    $current = '';
    $inQuotes = false;
    $lineLength = strlen($line);
    
    for ($i = 0; $i < $lineLength; $i++) {
        $char = $line[$i];
        
        if ($char === '"') {
            if ($inQuotes && isset($line[$i + 1]) && $line[$i + 1] === '"') {
                $current .= '"';
                $i++;
            } else {
                $inQuotes = !$inQuotes;
            }
        } elseif ($char === ',' && !$inQuotes) {
            $result[] = $current;
            $current = '';
        } else {
            $current .= $char;
        }
    }
    
    $result[] = $current;
    return $result;
}

/**
 * Remove surrounding quotes and trim whitespace
 */
function cleanValue(string $value): string {
    if (empty($value)) return '';
    return trim(preg_replace('/^["\']|["\']$/', '', $value));
}
