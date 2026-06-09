#!/bin/bash

# ============================================================================
# Easy Payment Gateway - Create Payment Example
# ============================================================================
# This script demonstrates how to create a payment using the Easy Payment API.
#
# Prerequisites:
#   - curl installed (https://curl.se/)
#   - jq installed for JSON formatting (https://stedolan.github.io/jq/)
#   - Valid API key and merchant ID from Easy Payment dashboard
#
# Usage:
#   chmod +x create-payment.sh
#   ./create-payment.sh
# ============================================================================

# --- Configuration ---
BASE_URL="https://api.easypayment.dev"
API_KEY="epk_live_9a8b7c6d5e4f3g2h1i0j"
MERCHANT_ID="MCH-2024-001"

# --- Step 1: Get Access Token ---
echo "=========================================="
echo "Step 1: Getting access token..."
echo "=========================================="

TOKEN_RESPONSE=$(curl -s -X POST \
  "${BASE_URL}/api/auth/token" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{
    \"merchant_id\": \"${MERCHANT_ID}\",
    \"api_key\": \"${API_KEY}\"
  }")

echo "Token Response:"
echo "${TOKEN_RESPONSE}" | jq '.' 2>/dev/null || echo "${TOKEN_RESPONSE}"

# Extract the access token
ACCESS_TOKEN=$(echo "${TOKEN_RESPONSE}" | jq -r '.data.access_token' 2>/dev/null)

if [ -z "${ACCESS_TOKEN}" ] || [ "${ACCESS_TOKEN}" = "null" ]; then
  echo "Error: Failed to obtain access token. Please check your credentials."
  exit 1
fi

echo ""
echo "Access token obtained successfully!"
echo ""

# --- Step 2: Create Payment ---
echo "=========================================="
echo "Step 2: Creating payment..."
echo "=========================================="

PAYMENT_RESPONSE=$(curl -s -X POST \
  "${BASE_URL}/api/pay/create" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-API-Key: ${API_KEY}" \
  -H "Authorization: Bearer ${ACCESS_TOKEN}" \
  -d '{
    "slug": "order-2024-12345",
    "amount": 2999.99,
    "method": "card",
    "customerName": "John Doe",
    "customerEmail": "john.doe@example.com",
    "customerPhone": "+8801712345678"
  }')

echo "Payment Response:"
echo "${PAYMENT_RESPONSE}" | jq '.' 2>/dev/null || echo "${PAYMENT_RESPONSE}"

# Extract the transaction ID
TRX_ID=$(echo "${PAYMENT_RESPONSE}" | jq -r '.data.trxId' 2>/dev/null)

if [ -z "${TRX_ID}" ] || [ "${TRX_ID}" = "null" ]; then
  echo "Error: Failed to create payment."
  exit 1
fi

echo ""
echo "Payment created successfully!"
echo "Transaction ID: ${TRX_ID}"
echo ""

# Extract the payment URL
PAYMENT_URL=$(echo "${PAYMENT_RESPONSE}" | jq -r '.data.paymentUrl' 2>/dev/null)
if [ -n "${PAYMENT_URL}" ] && [ "${PAYMENT_URL}" != "null" ]; then
  echo "Payment URL: ${PAYMENT_URL}"
  echo "Redirect your customer to this URL to complete payment."
fi

echo ""
echo "=========================================="
echo "Done! Save the Transaction ID for verification."
echo "=========================================="
