<?php

/**
 * ============================================================================
 * Easy Payment Gateway - PHP Webhook Handler Example
 * ============================================================================
 *
 * This example demonstrates how to receive and verify webhook events
 * from the Easy Payment Gateway using plain PHP.
 *
 * Usage:
 *   1. Deploy this file to your web server (must support HTTPS)
 *   2. Configure the WEBHOOK_SECRET constant below
 *   3. Set the webhook URL in your Easy Payment merchant dashboard
 *   4. Test using the Test Webhook endpoint
 *
 * Important:
 *   - Always verify the webhook signature to ensure authenticity
 *   - Always respond with HTTP 200 to acknowledge receipt
 *   - Process webhooks asynchronously to avoid timeouts
 *   - Your endpoint must use HTTPS in production
 *
 * ============================================================================
 */

// --- Configuration ---
define('WEBHOOK_SECRET', getenv('WEBHOOK_SECRET') ?: 'whsec_1a2b3c4d5e6f7g8h9i0j');
define('TIMESTAMP_TOLERANCE_SECONDS', 300); // 5 minutes

// Set content type for all responses
header('Content-Type: application/json');

/**
 * Verify the webhook signature using HMAC-SHA256
 *
 * @param string $payload   Raw request body
 * @param string $signature Signature from X-EasyPay-Signature header
 * @param string $secret    Webhook secret from merchant dashboard
 * @return bool Whether the signature is valid
 */
function verifySignature(string $payload, string $signature, string $secret): bool
{
    // Signature should start with "sha256="
    if (empty($signature) || !str_starts_with($signature, 'sha256=')) {
        return false;
    }

    // Extract the hash from the signature header
    $receivedHash = substr($signature, 7); // Remove "sha256=" prefix

    // Compute the expected hash using HMAC-SHA256
    $expectedHash = hash_hmac('sha256', $payload, $secret);

    // Use hash_equals for timing-safe comparison to prevent timing attacks
    return hash_equals($expectedHash, $receivedHash);
}

/**
 * Check if the webhook timestamp is within the acceptable window
 *
 * @param string $timestamp       Unix timestamp from X-EasyPay-Timestamp header
 * @param int    $toleranceSeconds Acceptable time difference in seconds
 * @return bool Whether the timestamp is within tolerance
 */
function isTimestampValid(string $timestamp, int $toleranceSeconds = TIMESTAMP_TOLERANCE_SECONDS): bool
{
    $webhookTime = (int) $timestamp;
    $currentTime = time();
    return abs($currentTime - $webhookTime) <= $toleranceSeconds;
}

/**
 * Log a message to a webhook log file
 *
 * @param string $message The message to log
 */
function logWebhook(string $message): void
{
    $logEntry = sprintf(
        "[%s] %s%s",
        date('Y-m-d H:i:s'),
        $message,
        PHP_EOL
    );

    // Log to a dedicated webhook log file
    file_put_contents(__DIR__ . '/webhook.log', $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Process the webhook event based on its type
 *
 * @param array $event The parsed webhook event
 */
function processWebhookEvent(array $event): void
{
    $eventType = $event['event'] ?? 'unknown';
    $data = $event['data'] ?? [];

    switch ($eventType) {
        case 'payment.completed':
            logWebhook(sprintf(
                "✅ Payment completed: %s | Amount: %s %s | Customer: %s (%s)",
                $data['trxId'] ?? 'N/A',
                $data['amount'] ?? '0',
                $data['currency'] ?? 'N/A',
                $data['customerName'] ?? 'N/A',
                $data['customerEmail'] ?? 'N/A'
            ));
            // TODO: Update your database, fulfill the order, send confirmation email, etc.
            // Example:
            // $order = Order::findBySlug($data['slug']);
            // $order->update(['status' => 'paid', 'paid_at' => $data['paidAt']]);
            // Mail::to($data['customerEmail'])->send(new OrderConfirmation($order));
            break;

        case 'payment.failed':
            logWebhook(sprintf(
                "❌ Payment failed: %s | Customer: %s",
                $data['trxId'] ?? 'N/A',
                $data['customerName'] ?? 'N/A'
            ));
            // TODO: Notify customer, update order status, etc.
            break;

        case 'payment.refunded':
            logWebhook(sprintf(
                "💰 Payment refunded: %s | Amount: %s %s",
                $data['trxId'] ?? 'N/A',
                $data['amount'] ?? '0',
                $data['currency'] ?? 'N/A'
            ));
            // TODO: Update order status, notify customer, process refund in your system, etc.
            break;

        case 'payment.cancelled':
            logWebhook(sprintf(
                "🚫 Payment cancelled: %s",
                $data['trxId'] ?? 'N/A'
            ));
            // TODO: Update order status, release inventory, etc.
            break;

        default:
            logWebhook(sprintf(
                "⚠️ Unknown event type: %s | Data: %s",
                $eventType,
                json_encode($data)
            ));
    }
}

// ============================================================================
// Main Webhook Handler
// ============================================================================

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

logWebhook("--- Incoming Webhook ---");

try {
    // Get the raw request body
    $rawBody = file_get_contents('php://input');

    if (empty($rawBody)) {
        logWebhook("❌ Empty request body");
        http_response_code(400);
        echo json_encode(['error' => 'Empty request body']);
        exit;
    }

    // Get signature and timestamp from headers
    // Note: HTTP headers are typically available as $_SERVER['HTTP_*'] in PHP
    $signature = $_SERVER['HTTP_X_EASYPAY_SIGNATURE'] ?? '';
    $timestamp = $_SERVER['HTTP_X_EASYPAY_TIMESTAMP'] ?? '';

    // Step 1: Verify the signature
    if (!verifySignature($rawBody, $signature, WEBHOOK_SECRET)) {
        logWebhook("❌ Invalid webhook signature - rejecting");
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }

    // Step 2: Verify the timestamp (prevent replay attacks)
    if (!empty($timestamp) && !isTimestampValid($timestamp)) {
        logWebhook("❌ Webhook timestamp outside acceptable window - rejecting");
        http_response_code(401);
        echo json_encode(['error' => 'Timestamp expired']);
        exit;
    }

    // Step 3: Parse the event payload
    $event = json_decode($rawBody, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        logWebhook("❌ Invalid JSON payload: " . json_last_error_msg());
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }

    logWebhook(sprintf(
        "📨 Event: %s | Merchant: %s",
        $event['event'] ?? 'unknown',
        $event['merchantId'] ?? 'unknown'
    ));

    // Step 4: Respond immediately with 200 to acknowledge receipt
    // This must be done quickly (within 10 seconds) to avoid retries
    http_response_code(200);
    echo json_encode(['received' => true]);

    // Step 5: Process the event
    // For production, consider dispatching to a queue for async processing
    try {
        processWebhookEvent($event);
        logWebhook("✅ Webhook processed successfully");
    } catch (Exception $e) {
        logWebhook("❌ Error processing webhook event: " . $e->getMessage());
        // TODO: Add to a retry queue or dead letter queue
    }

} catch (Exception $e) {
    logWebhook("❌ Error handling webhook: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
