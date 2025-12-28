<?php
/**
 * Zapach International - Inquiry Endpoint
 * 
 * POST /api/inquiry
 * 
 * Handles product inquiries and complaints.
 * - Saves to Google Sheets via Apps Script
 * - Sends confirmation email via Brevo API
 * 
 * Equivalent to src/pages/api/inquiry.ts
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/response.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

// Get request body
$body = getJsonBody();

if ($body === null) {
    errorResponse('Invalid JSON body', 400);
}

try {
    // Check if this is a complaint/contact form submission
    if (isset($body['type']) && $body['type'] === 'complaint') {
        $fullName = $body['fullName'] ?? null;
        $email = $body['email'] ?? null;
        $message = $body['message'] ?? null;
        
        if (empty($fullName) || empty($email) || empty($message)) {
            errorResponse('Missing required fields', 400);
        }
        
        $complaintData = [
            'fullName' => $fullName,
            'email' => $email,
            'message' => $message,
            'submittedAt' => date('c')
        ];
        
        // Save to "Complaints" sheet
        saveToGoogleSheet([
            'action' => 'addComplaint',
            'data' => $complaintData
        ]);
        
        // Create mocked inquiry for email
        $mockedInquiry = [
            'category' => 'Contact Form',
            'productName' => 'General Inquiry',
            'quantity' => 0,
            'scale' => 'N/A',
            'email' => $email,
            'phone' => 'N/A',
            'additionalDetails' => "Name: $fullName\nMessage: $message",
            'submittedAt' => date('c')
        ];
        
        sendConfirmationEmail($mockedInquiry);
        
        jsonResponse(['success' => true]);
    }
    
    // Regular inquiry handling
    $category = $body['category'] ?? null;
    $productName = $body['productName'] ?? null;
    $quantity = $body['quantity'] ?? null;
    $scale = $body['scale'] ?? null;
    $email = $body['email'] ?? null;
    $phone = $body['phone'] ?? 'N/A';
    $additionalDetails = $body['additionalDetails'] ?? '';
    
    // Validate required fields
    if (empty($category) || empty($productName) || $quantity === null || empty($scale) || empty($email)) {
        errorResponse('Missing required fields', 400);
    }
    
    $inquiry = [
        'category' => $category,
        'productName' => $productName,
        'quantity' => floatval($quantity),
        'scale' => $scale,
        'email' => $email,
        'phone' => $phone,
        'additionalDetails' => $additionalDetails,
        'submittedAt' => date('c')
    ];
    
    // 1. Save to Google Sheets
    saveToGoogleSheet([
        'action' => 'addInquiry',
        'data' => $inquiry
    ]);
    
    // 2. Send confirmation email via Brevo
    sendConfirmationEmail($inquiry);
    
    jsonResponse(['success' => true, 'message' => 'Inquiry submitted successfully']);
    
} catch (Exception $e) {
    error_log('Error processing inquiry: ' . $e->getMessage());
    errorResponse('Failed to process inquiry', 500);
}

/**
 * Save data to Google Sheet via Apps Script Web App
 */
function saveToGoogleSheet(array $payload): void {
    if (empty(GOOGLE_SHEET_ID)) {
        error_log('Google Sheet ID not configured, skipping sheet save');
        return;
    }
    
    if (empty(GOOGLE_APPS_SCRIPT_URL)) {
        error_log('Google Apps Script URL not configured');
        return;
    }
    
    try {
        $result = curlPost(GOOGLE_APPS_SCRIPT_URL, $payload);
        
        if (!$result['success']) {
            throw new Exception('Failed to save to sheet: HTTP ' . $result['httpCode']);
        }
    } catch (Exception $e) {
        error_log('Error saving to Google Sheet: ' . $e->getMessage());
        // Don't throw - we still want to send the email
    }
}

/**
 * Send confirmation email via Brevo API
 */
function sendConfirmationEmail(array $inquiry): void {
    if (empty(BREVO_API_KEY)) {
        error_log('Brevo API key not configured, skipping email');
        return;
    }
    
    $quantityHtml = '';
    if ($inquiry['quantity'] > 0) {
        $quantityHtml = sprintf('
        <div class="detail-row">
          <span class="detail-label">Quantity</span>
          <span class="detail-value">%s %s</span>
        </div>
        ', $inquiry['quantity'], $inquiry['scale']);
    }
    
    $additionalHtml = '';
    if (!empty($inquiry['additionalDetails'])) {
        $additionalHtml = sprintf('
        <div class="detail-row" style="border-bottom: none;">
          <span class="detail-label">Additional Notes</span>
          <span class="detail-value">%s</span>
        </div>
        ', htmlspecialchars($inquiry['additionalDetails']));
    }
    
    $emailContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
    .header { background: linear-gradient(135deg, #059669, #10b981); padding: 30px; border-radius: 12px 12px 0 0; text-align: center; }
    .header h1 { color: white; margin: 0; font-size: 24px; }
    .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
    .product-card { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border: 1px solid #e5e7eb; }
    .detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
    .detail-label { color: #6b7280; font-size: 14px; }
    .detail-value { font-weight: 600; color: #111827; }
    .footer { background: #1f2937; padding: 20px; border-radius: 0 0 12px 12px; text-align: center; color: #9ca3af; font-size: 12px; }
    .footer a { color: #10b981; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>✓ Inquiry Received</h1>
    </div>
    <div class="content">
      <p>Dear Customer,</p>
      <p>Thank you for your interest in our products. We have received your inquiry and our team will review it shortly.</p>
      
      <div class="product-card">
        <h3 style="margin-top: 0; color: #059669;">Inquiry Details</h3>
        <div class="detail-row">
          <span class="detail-label">Category</span>
          <span class="detail-value">{$inquiry['category']}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Product</span>
          <span class="detail-value">{$inquiry['productName']}</span>
        </div>
        $quantityHtml
        $additionalHtml
      </div>
      
      <p><strong>What happens next?</strong></p>
      <ul>
        <li>Our team will review your inquiry within 24-48 hours</li>
        <li>You'll receive a detailed quote via email</li>
        <li>For urgent requests, call us at +91 9978264123</li>
      </ul>
      
      <p>Best regards,<br><strong>Zapach International Team</strong></p>
    </div>
    <div class="footer">
      <p>Zapach International | Mahesana, Gujarat, India</p>
      <p><a href="https://zapachinternational.com">www.zapachinternational.com</a></p>
    </div>
  </div>
</body>
</html>
HTML;

    try {
        $result = curlPost(BREVO_API_URL, [
            'sender' => [
                'name' => 'Zapach International',
                'email' => COMPANY_EMAIL
            ],
            'to' => [['email' => $inquiry['email']]],
            'bcc' => [['email' => COMPANY_EMAIL]],
            'subject' => "Inquiry Received - {$inquiry['productName']}",
            'htmlContent' => $emailContent
        ], [
            'api-key: ' . BREVO_API_KEY,
            'Accept: application/json'
        ]);
        
        if (!$result['success']) {
            $errorData = $result['data'] ?? [];
            throw new Exception('Brevo API error: ' . json_encode($errorData));
        }
    } catch (Exception $e) {
        error_log('Error sending email: ' . $e->getMessage());
        throw $e;
    }
}
