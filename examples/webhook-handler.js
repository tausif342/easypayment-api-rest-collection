/**
 * ============================================================================
 * Easy Payment Gateway - Node.js Webhook Handler Example
 * ============================================================================
 *
 * This example demonstrates how to receive and verify webhook events
 * from the Easy Payment Gateway using Express.js.
 *
 * Prerequisites:
 *   npm install express
 *
 * Usage:
 *   node webhook-handler.js
 *
 * The server will start on port 3000 and listen for webhook events at:
 *   POST http://localhost:3000/webhooks/easypayment
 *
 * Important:
 *   - Always verify the webhook signature to ensure authenticity
 *   - Always respond with HTTP 200 to acknowledge receipt
 *   - Process webhooks asynchronously to avoid timeouts
 *   - Your endpoint must use HTTPS in production
 *
 * ============================================================================
 */

const crypto = require("crypto");
const express = require("express");

// --- Configuration ---
const PORT = process.env.PORT || 3000;
const WEBHOOK_SECRET = process.env.WEBHOOK_SECRET || "whsec_1a2b3c4d5e6f7g8h9i0j";
const WEBHOOK_PATH = "/webhooks/easypayment";

// Initialize Express app
const app = express();

// Middleware to capture raw body for signature verification
// This is critical - you must verify the signature against the raw body
app.use(WEBHOOK_PATH, express.raw({ type: "application/json" }));

/**
 * Verify the webhook signature using HMAC-SHA256
 *
 * @param {string} payload - Raw request body as a string
 * @param {string} signature - Signature from X-EasyPay-Signature header
 * @param {string} secret - Your webhook secret from the merchant dashboard
 * @returns {boolean} - Whether the signature is valid
 */
function verifySignature(payload, signature, secret) {
  if (!signature || !signature.startsWith("sha256=")) {
    return false;
  }

  // Extract the hash from the signature header
  const receivedHash = signature.replace("sha256=", "");

  // Compute the expected hash using HMAC-SHA256
  const expectedHash = crypto
    .createHmac("sha256", secret)
    .update(payload, "utf8")
    .digest("hex");

  // Use timing-safe comparison to prevent timing attacks
  try {
    return crypto.timingSafeEqual(
      Buffer.from(receivedHash, "hex"),
      Buffer.from(expectedHash, "hex")
    );
  } catch {
    return false;
  }
}

/**
 * Check if the webhook timestamp is within the acceptable window
 *
 * @param {string} timestamp - Unix timestamp from X-EasyPay-Timestamp header
 * @param {number} toleranceMs - Acceptable time difference in milliseconds (default: 5 minutes)
 * @returns {boolean} - Whether the timestamp is within tolerance
 */
function isTimestampValid(timestamp, toleranceMs = 5 * 60 * 1000) {
  const webhookTime = parseInt(timestamp, 10) * 1000;
  const currentTime = Date.now();
  return Math.abs(currentTime - webhookTime) <= toleranceMs;
}

/**
 * Process the webhook event based on its type
 *
 * @param {object} event - The parsed webhook event
 */
async function processWebhookEvent(event) {
  const { event: eventType, data } = event;

  switch (eventType) {
    case "payment.completed":
      console.log(`✅ Payment completed: ${data.trxId}`);
      console.log(`   Amount: ${data.amount} ${data.currency}`);
      console.log(`   Customer: ${data.customerName} (${data.customerEmail})`);
      // TODO: Update your database, fulfill the order, send confirmation email, etc.
      // Example:
      // await Order.findBySlug(data.slug).update({ status: 'paid', paidAt: data.paidAt });
      // await sendOrderConfirmationEmail(data.customerEmail, data.slug);
      break;

    case "payment.failed":
      console.log(`❌ Payment failed: ${data.trxId}`);
      console.log(`   Customer: ${data.customerName}`);
      // TODO: Notify customer, update order status, etc.
      break;

    case "payment.refunded":
      console.log(`💰 Payment refunded: ${data.trxId}`);
      console.log(`   Amount: ${data.amount} ${data.currency}`);
      // TODO: Update order status, notify customer, process refund in your system, etc.
      break;

    case "payment.cancelled":
      console.log(`🚫 Payment cancelled: ${data.trxId}`);
      // TODO: Update order status, release inventory, etc.
      break;

    default:
      console.log(`⚠️  Unknown event type: ${eventType}`);
      console.log(`   Data:`, JSON.stringify(data, null, 2));
  }
}

// --- Webhook Endpoint ---
app.post(WEBHOOK_PATH, async (req, res) => {
  console.log("\n--- Incoming Webhook ---");

  try {
    // Get signature and timestamp from headers
    const signature = req.headers["x-easypay-signature"];
    const timestamp = req.headers["x-easypay-timestamp"];

    // Get raw body (captured by express.raw middleware)
    const rawBody = req.body.toString("utf8");

    // Step 1: Verify the signature
    if (!verifySignature(rawBody, signature, WEBHOOK_SECRET)) {
      console.error("❌ Invalid webhook signature - rejecting");
      return res.status(401).json({ error: "Invalid signature" });
    }

    // Step 2: Verify the timestamp (prevent replay attacks)
    if (timestamp && !isTimestampValid(timestamp)) {
      console.error("❌ Webhook timestamp outside acceptable window - rejecting");
      return res.status(401).json({ error: "Timestamp expired" });
    }

    // Step 3: Parse the event payload
    const event = JSON.parse(rawBody);
    console.log(`📨 Event: ${event.event}`);
    console.log(`   Merchant: ${event.merchantId}`);

    // Step 4: Respond immediately with 200 to acknowledge receipt
    // This must be done quickly (within 10 seconds) to avoid retries
    res.status(200).json({ received: true });

    // Step 5: Process the event asynchronously
    // Do any heavy processing after responding to avoid timeouts
    try {
      await processWebhookEvent(event);
      console.log("✅ Webhook processed successfully");
    } catch (processingError) {
      console.error("❌ Error processing webhook event:", processingError.message);
      // TODO: Add to a retry queue or dead letter queue
    }
  } catch (error) {
    console.error("❌ Error handling webhook:", error.message);

    // Only respond with error if we haven't already sent a 200
    if (!res.headersSent) {
      res.status(500).json({ error: "Internal server error" });
    }
  }
});

// --- Health Check Endpoint ---
app.get("/health", (req, res) => {
  res.json({ status: "ok", timestamp: new Date().toISOString() });
});

// --- Start Server ---
app.listen(PORT, () => {
  console.log(`🚀 Easy Payment Webhook Handler running on port ${PORT}`);
  console.log(`   Webhook endpoint: http://localhost:${PORT}${WEBHOOK_PATH}`);
  console.log(`   Health check: http://localhost:${PORT}/health`);
  console.log("");
  console.log(`⚠️  Remember to use HTTPS in production!`);
  console.log(`   You can use ngrok for local testing: ngrok http ${PORT}`);
});
