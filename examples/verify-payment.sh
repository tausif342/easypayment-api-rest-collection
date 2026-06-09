#!/bin/bash

# ============================================================================
# Easy Payment Gateway - Verify Payment Example
# ============================================================================
# This script demonstrates how to verify a payment status using the Easy Payment API.
#
# Prerequisites:
#   - curl installed (https://curl.se/)
#   - jq installed for JSON formatting (https://stedolan.github.io/jq/)
#   - Valid API key from Easy Payment dashboard
#   - A valid transaction ID from a created payment
#
# Usage:
#   chmod +x verify-payment.sh
#   ./verify-payment.sh [TRX_ID]
#
#   If TRX_ID is not provided, a default example ID will be used.
# ============================================================================

# --- Configuration ---
BASE_URL="https://api.easypayment.dev"
API_KEY="epk_live_9a8b7c6d5e4f3g2h1i0j"
MERCHANT_ID="MCH-2024-001"

# Use command line argument or default transaction ID
TRX_ID="${1:-EP-TXN-20240312-78901}"

echo "=========================================="
echo "Easy Payment - Verify Payment Status"
echo "=========================================="
echo "Transaction ID: ${TRX_ID}"
echo ""

# --- Step 1: Get Access Token ---
echo "Step 1: Getting access token..."

TOKEN_RESPONSE=$(curl -s -X POST \
  "${BASE_URL}/api/auth/token" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{
    \"merchant_id\": \"${MERCHANT_ID}\",
    \"api_key\": \"${API_KEY}\"
  }")

ACCESS_TOKEN=$(echo "${TOKEN_RESPONSE}" | jq -r '.data.access_token' 2>/dev/null)

if [ -z "${ACCESS_TOKEN}" ] || [ "${ACCESS_TOKEN}" = "null" ]; then
  echo "Error: Failed to obtain access token."
  exit 1
fi

echo "Token obtained!"
echo ""

# --- Step 2: Verify Payment ---
echo "Step 2: Verifying payment status..."

VERIFY_RESPONSE=$(curl -s -X GET \
  "${BASE_URL}/api/pay/verify/${TRX_ID}" \
  -H "Accept: application/json" \
  -H "X-API-Key: ${API_KEY}" \
  -H "Authorization: Bearer ${ACCESS_TOKEN}")

echo "Verification Response:"
echo "${VERIFY_RESPONSE}" | jq '.' 2>/dev/null || echo "${VERIFY_RESPONSE}"

# Extract and display status
STATUS=$(echo "${VERIFY_RESPONSE}" | jq -r '.data.status' 2>/dev/null)

echo ""
echo "=========================================="
echo "Payment Status: ${STATUS}"
echo "=========================================="

# Interpret the status
case "${STATUS}" in
  "pending")
    echo "⏳ Payment is pending. The customer has not completed payment yet."
    echo "   Poll this endpoint every 5 seconds until status changes."
    ;;
  "processing")
    echo "🔄 Payment is being processed. Please wait."
    ;;
  "completed")
    echo "✅ Payment has been completed successfully!"
    PAID_AT=$(echo "${VERIFY_RESPONSE}" | jq -r '.data.paidAt' 2>/dev/null)
    echo "   Paid at: ${PAID_AT}"
    ;;
  "failed")
    echo "❌ Payment has failed. Please try again or contact support."
    ;;
  "refunded")
    echo "💰 Payment has been refunded."
    ;;
  "cancelled")
    echo "🚫 Payment was cancelled."
    ;;
  "expired")
    echo "⌛ Payment has expired. Create a new payment."
    ;;
  *)
    echo "❓ Unknown status: ${STATUS}"
    ;;
esac

echo ""
echo "Rate Limit Remaining: $(echo "${VERIFY_RESPONSE}" | jq -r '.headers["X-RateLimit-Remaining"] // "N/A"' 2>/dev/null)"
