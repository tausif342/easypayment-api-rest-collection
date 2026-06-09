"""
============================================================================
Easy Payment Gateway - Python Webhook Handler Example
============================================================================

This example demonstrates how to receive and verify webhook events
from the Easy Payment Gateway using Flask.

Prerequisites:
    pip install flask

Usage:
    python webhook-handler.py

The server will start on port 3000 and listen for webhook events at:
    POST http://localhost:3000/webhooks/easypayment

Important:
    - Always verify the webhook signature to ensure authenticity
    - Always respond with HTTP 200 to acknowledge receipt
    - Process webhooks asynchronously to avoid timeouts
    - Your endpoint must use HTTPS in production

============================================================================
"""

import os
import hmac
import hashlib
import json
import time
import logging
from flask import Flask, request, jsonify

# --- Configuration ---
PORT = int(os.environ.get("PORT", 3000))
WEBHOOK_SECRET = os.environ.get("WEBHOOK_SECRET", "whsec_1a2b3c4d5e6f7g8h9i0j")
WEBHOOK_PATH = "/webhooks/easypayment"
TIMESTAMP_TOLERANCE_SECONDS = 300  # 5 minutes

# --- Logging Setup ---
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
)
logger = logging.getLogger("easypayment-webhook")

# --- Initialize Flask App ---
app = Flask(__name__)


def verify_signature(payload: bytes, signature: str, secret: str) -> bool:
    """
    Verify the webhook signature using HMAC-SHA256.

    Args:
        payload:   Raw request body as bytes
        signature: Signature from X-EasyPay-Signature header
        secret:    Webhook secret from merchant dashboard

    Returns:
        bool: Whether the signature is valid
    """
    if not signature or not signature.startswith("sha256="):
        return False

    # Extract the hash from the signature header
    received_hash = signature.replace("sha256=", "", 1)

    # Compute the expected hash using HMAC-SHA256
    expected_hash = hmac.new(
        secret.encode("utf-8"), payload, hashlib.sha256
    ).hexdigest()

    # Use hmac.compare_digest for timing-safe comparison to prevent timing attacks
    return hmac.compare_digest(expected_hash, received_hash)


def is_timestamp_valid(timestamp: str, tolerance_seconds: int = TIMESTAMP_TOLERANCE_SECONDS) -> bool:
    """
    Check if the webhook timestamp is within the acceptable window.

    Args:
        timestamp:         Unix timestamp from X-EasyPay-Timestamp header
        tolerance_seconds: Acceptable time difference in seconds

    Returns:
        bool: Whether the timestamp is within tolerance
    """
    try:
        webhook_time = int(timestamp)
        current_time = int(time.time())
        return abs(current_time - webhook_time) <= tolerance_seconds
    except (ValueError, TypeError):
        return False


def process_webhook_event(event: dict) -> None:
    """
    Process the webhook event based on its type.

    Args:
        event: The parsed webhook event dictionary
    """
    event_type = event.get("event", "unknown")
    data = event.get("data", {})

    if event_type == "payment.completed":
        logger.info(
            f"✅ Payment completed: {data.get('trxId', 'N/A')} | "
            f"Amount: {data.get('amount', 0)} {data.get('currency', 'N/A')} | "
            f"Customer: {data.get('customerName', 'N/A')} ({data.get('customerEmail', 'N/A')})"
        )
        # TODO: Update your database, fulfill the order, send confirmation email, etc.
        # Example:
        # order = Order.query.filter_by(slug=data['slug']).first()
        # order.status = 'paid'
        # order.paid_at = data['paidAt']
        # db.session.commit()
        # send_order_confirmation_email(data['customerEmail'], order)

    elif event_type == "payment.failed":
        logger.info(
            f"❌ Payment failed: {data.get('trxId', 'N/A')} | "
            f"Customer: {data.get('customerName', 'N/A')}"
        )
        # TODO: Notify customer, update order status, etc.

    elif event_type == "payment.refunded":
        logger.info(
            f"💰 Payment refunded: {data.get('trxId', 'N/A')} | "
            f"Amount: {data.get('amount', 0)} {data.get('currency', 'N/A')}"
        )
        # TODO: Update order status, notify customer, process refund in your system, etc.

    elif event_type == "payment.cancelled":
        logger.info(f"🚫 Payment cancelled: {data.get('trxId', 'N/A')}")
        # TODO: Update order status, release inventory, etc.

    else:
        logger.warning(f"⚠️  Unknown event type: {event_type}")
        logger.warning(f"   Data: {json.dumps(data, indent=2)}")


@app.route(WEBHOOK_PATH, methods=["POST"])
def handle_webhook():
    """Handle incoming webhook events from Easy Payment Gateway."""
    logger.info("--- Incoming Webhook ---")

    try:
        # Get the raw request body
        raw_body = request.get_data()

        if not raw_body:
            logger.error("❌ Empty request body")
            return jsonify({"error": "Empty request body"}), 400

        # Get signature and timestamp from headers
        signature = request.headers.get("X-EasyPay-Signature", "")
        timestamp = request.headers.get("X-EasyPay-Timestamp", "")

        # Step 1: Verify the signature
        if not verify_signature(raw_body, signature, WEBHOOK_SECRET):
            logger.error("❌ Invalid webhook signature - rejecting")
            return jsonify({"error": "Invalid signature"}), 401

        # Step 2: Verify the timestamp (prevent replay attacks)
        if timestamp and not is_timestamp_valid(timestamp):
            logger.error("❌ Webhook timestamp outside acceptable window - rejecting")
            return jsonify({"error": "Timestamp expired"}), 401

        # Step 3: Parse the event payload
        event = request.get_json(force=True)

        if not event:
            logger.error("❌ Invalid JSON payload")
            return jsonify({"error": "Invalid JSON"}), 400

        logger.info(
            f"📨 Event: {event.get('event', 'unknown')} | "
            f"Merchant: {event.get('merchantId', 'unknown')}"
        )

        # Step 4: Respond immediately with 200 to acknowledge receipt
        # This must be done quickly (within 10 seconds) to avoid retries

        # Step 5: Process the event
        # For production, consider using a task queue (Celery, RQ, etc.)
        try:
            process_webhook_event(event)
            logger.info("✅ Webhook processed successfully")
        except Exception as processing_error:
            logger.error(f"❌ Error processing webhook event: {processing_error}")
            # TODO: Add to a retry queue or dead letter queue

        return jsonify({"received": True}), 200

    except Exception as e:
        logger.error(f"❌ Error handling webhook: {e}")
        return jsonify({"error": "Internal server error"}), 500


@app.route("/health", methods=["GET"])
def health_check():
    """Health check endpoint."""
    return jsonify({"status": "ok", "timestamp": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime())})


if __name__ == "__main__":
    logger.info(f"🚀 Easy Payment Webhook Handler running on port {PORT}")
    logger.info(f"   Webhook endpoint: http://localhost:{PORT}{WEBHOOK_PATH}")
    logger.info(f"   Health check: http://localhost:{PORT}/health")
    logger.info("")
    logger.info("⚠️  Remember to use HTTPS in production!")
    logger.info("   You can use ngrok for local testing: ngrok http {}".format(PORT))

    app.run(host="0.0.0.0", port=PORT, debug=True)
