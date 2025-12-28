<?php
/**
 * Zapach International - Chatbot Endpoint
 * 
 * POST /api/chatbot
 * 
 * AI Chatbot using Groq API (llama-3.3-70b-versatile).
 * Equivalent to src/pages/api/chatbot.ts
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/response.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

// System prompt for the chatbot
$SYSTEM_PROMPT = <<<'PROMPT'
You are the Zapach Assistant, a professional representative for Zapach International.
Zapach International specializes in Essential Oils, Oleoresins, and Natural Extracts.

Your primary objective is to assist users through one of two specific flows:
1. PRODUCT INQUIRY: For users interested in buying or getting pricing.
2. FEEDBACK/COMPLAINT: For users who have an issue or feedback.

GUIDELINES:
- Warmly greet the user.
- If the intent isn't CLEAR yet, ask them politely if they would like to:
  a) Inquire about a product (Inquiry)
  b) Share feedback or lodge a complaint (Complaint)
- BE PROACTIVE. Tell them exactly what info you need to process their request.

REQUIRED DATA (MANDATORY for both flows):
1. Full Name
2. Email Address
3. Phone Number
4. Message (The specific product detail OR the complaint details)

STEPS:
1. Identify the flow (Inquiry or Complaint).
2. Collect the 4 mandatory fields. If they give partial info, ask for the rest.
3. Be professional and concise. NO EMOJIS.
4. Once ALL 4 fields are collected, confirm the details to the user and say our team will contact them within 24 hours.

FINAL OUTPUT:
After your confirmation message, you MUST append the following JSON data marker on a new line:
---DATA_COLLECTED---
{
  "type": "inquiry" | "complaint",
  "fullName": "...",
  "email": "...",
  "phone": "...",
  "message": "..."
}
PROMPT;

// Get request body
$body = getJsonBody();

if ($body === null) {
    errorResponse('Invalid JSON body', 400);
}

$message = $body['message'] ?? null;
$history = $body['history'] ?? [];

if (empty($message)) {
    errorResponse('Message is required', 400);
}

// Check API key
if (empty(GROQ_API_KEY)) {
    errorResponse('Groq API key not configured', 500);
}

try {
    // Build messages array
    $messages = [
        ['role' => 'system', 'content' => $SYSTEM_PROMPT]
    ];
    
    // Add history
    foreach ($history as $m) {
        $messages[] = [
            'role' => ($m['role'] === 'assistant') ? 'assistant' : 'user',
            'content' => $m['content']
        ];
    }
    
    // Add current message
    $messages[] = ['role' => 'user', 'content' => $message];
    
    // Call Groq API
    $groqResult = curlPost(GROQ_API_URL, [
        'messages' => $messages,
        'model' => GROQ_MODEL,
        'temperature' => 0.5,
        'max_tokens' => 1024,
        'top_p' => 1,
        'stream' => false
    ], [
        'Authorization: Bearer ' . GROQ_API_KEY
    ]);
    
    if (!$groqResult['success']) {
        throw new Exception('Groq API error: ' . ($groqResult['error'] ?: 'HTTP ' . $groqResult['httpCode']));
    }
    
    $responseData = $groqResult['data'];
    $text = $responseData['choices'][0]['message']['content'] ?? '';
    $event = null;
    
    // Handle Data Collection
    if (strpos($text, '---DATA_COLLECTED---') !== false) {
        $parts = explode('---DATA_COLLECTED---', $text, 2);
        $text = trim($parts[0]);
        
        try {
            $collectedData = json_decode(trim($parts[1]), true);
            
            if ($collectedData && json_last_error() === JSON_ERROR_NONE) {
                $event = ['type' => 'DATA_SAVED', 'data' => $collectedData];
                
                // Build inquiry payload
                $inquiryPayload = [
                    'type' => $collectedData['type'],
                    'fullName' => $collectedData['fullName'],
                    'email' => $collectedData['email'],
                    'phone' => $collectedData['phone'],
                    'message' => $collectedData['message'],
                    'category' => ($collectedData['type'] === 'inquiry') 
                        ? 'Chatbot Inquiry' 
                        : 'Chatbot Complaint',
                    'productName' => substr($collectedData['message'], 0, 50),
                    'quantity' => 0,
                    'scale' => 'chatbot',
                    'additionalDetails' => sprintf(
                        "Source: Groq Chatbot\nPhone: %s\nFull Message: %s",
                        $collectedData['phone'],
                        $collectedData['message']
                    )
                ];
                
                // Send to inquiry endpoint (fire and forget)
                if (!empty(BASE_URL)) {
                    $inquiryUrl = rtrim(BASE_URL, '/') . '/api/inquiry';
                    
                    // Non-blocking request (fire and forget)
                    $ch = curl_init($inquiryUrl);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => json_encode($inquiryPayload),
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_TIMEOUT => 5,
                        CURLOPT_NOSIGNAL => 1
                    ]);
                    curl_exec($ch);
                    curl_close($ch);
                } else {
                    error_log('Collected Data (No BASE_URL): ' . json_encode($inquiryPayload));
                }
            }
        } catch (Exception $e) {
            error_log('Error parsing collected data: ' . $e->getMessage());
        }
    }
    
    jsonResponse(['reply' => $text, 'event' => $event]);
    
} catch (Exception $e) {
    error_log('Groq API Error: ' . $e->getMessage());
    errorResponse('Groq API Error', 500, $e->getMessage());
}
