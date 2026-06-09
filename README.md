# Easy Payment API - REST Collection

Complete API collection for the **Easy Payment Gateway** platform. This package provides everything you need to integrate with the Easy Payment API, including Postman collections, Insomnia exports, OpenAPI specifications, and code examples.

## 📦 What's Included

```
integrations/api-rest-collection/
├── postman/
│   ├── EasyPayment_API.postman_collection.json    # Postman collection v2.1
│   └── EasyPayment_Environment.postman_environment.json  # Postman environment
├── insomnia/
│   └── EasyPayment_API_insomnia.json              # Insomnia collection v4
├── openapi/
│   └── openapi.yaml                               # OpenAPI 3.0 specification
├── examples/
│   ├── create-payment.sh                          # cURL - Create payment
│   ├── verify-payment.sh                          # cURL - Verify payment
│   ├── webhook-handler.js                         # Node.js webhook handler
│   ├── webhook-handler.php                        # PHP webhook handler
│   └── webhook-handler.py                         # Python webhook handler
├── README.md                                      # This file
└── LICENSE                                        # MIT License
```

---

## 🚀 Quick Start

### 1. Import into Postman

1. Open Postman
2. Click **Import** in the top-left corner
3. Select the following files:
   - `postman/EasyPayment_API.postman_collection.json` (the collection)
   - `postman/EasyPayment_Environment.postman_environment.json` (the environment)
4. Click **Import**
5. Select the **Easy Payment API - Development** environment from the environment dropdown in the top-right
6. Update the environment variables with your actual credentials:
   - `base_url`: Your API base URL
   - `merchant_id`: Your merchant ID
   - `api_key`: Your API key
7. Start with the **Get Token** request in the **Authentication** folder to obtain a Bearer token

### 2. Import into Insomnia

1. Open Insomnia
2. Click **Import/Export** → **Import Data** → **From File**
3. Select `insomnia/EasyPayment_API_insomnia.json`
4. The workspace, environments, and all requests will be imported
5. Switch to the **Development** environment for sandbox testing or **Base Environment** for production
6. Update the environment variables with your credentials

### 3. Use the OpenAPI Specification

The OpenAPI 3.0 spec can be used with any tool that supports the format:

- **Swagger UI**: Paste the YAML at [swagger.io/swagger-ui](https://swagger.io/tools/swagger-ui/)
- **Swagger Codegen**: Generate client SDKs in any language
- **Stoplight Studio**: Visual API design and documentation tool
- **ReadMe**: Import into your ReadMe project for hosted API docs

---

## ⚙️ Environment Setup

### Environment Variables

| Variable | Description | Default Value |
|---|---|---|
| `base_url` | API base URL | `https://api.easypayment.dev` |
| `merchant_id` | Your merchant identifier | `MCH-2024-001` |
| `api_key` | Your API key | `epk_live_9a8b7c6d5e4f3g2h1i0j` |
| `api_token` | Bearer token (auto-populated) | *(empty - obtained via Get Token)* |
| `webhook_secret` | Secret for webhook signature verification | `whsec_1a2b3c4d5e6f7g8h9i0j` |

### Sandbox vs Production

| Environment | Base URL | API Key Prefix |
|---|---|---|
| Sandbox | `https://sandbox-api.easypayment.dev` | `epk_test_` |
| Production | `https://api.easypayment.dev` | `epk_live_` |

> ⚠️ **Always test your integration in the sandbox environment first.** Sandbox transactions do not process real payments.

---

## 📡 API Overview

### Authentication

All API requests require authentication via two mechanisms:

1. **API Key** — Passed in the `X-API-Key` header. Available from your merchant dashboard.
2. **Bearer Token** — Obtained via the `POST /api/auth/token` endpoint. Valid for 24 hours.

```
X-API-Key: epk_live_9a8b7c6d5e4f3g2h1i0j
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
```

---

### Endpoints

#### Authentication

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/auth/token` | Get access token |
| `POST` | `/api/auth/refresh` | Refresh access token |

#### Payments

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/pay/create` | Create a new payment |
| `GET` | `/api/pay/verify/{trxId}` | Verify payment status |
| `POST` | `/api/pay/refund` | Refund a payment |

#### Merchant

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/merchant/me` | Get merchant profile |
| `GET` | `/api/merchant/methods` | Get available payment methods |
| `GET` | `/api/merchant/transactions` | Get transactions list |

#### Webhooks

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/merchant/webhook` | Test webhook endpoint |

---

## 📋 API Reference

### POST /api/auth/token

Obtain a new API access token.

**Request:**

```json
{
    "merchant_id": "MCH-2024-001",
    "api_key": "epk_live_9a8b7c6d5e4f3g2h1i0j"
}
```

**Response (200):**

```json
{
    "success": true,
    "data": {
        "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
        "token_type": "Bearer",
        "expires_in": 86400
    }
}
```

---

### POST /api/pay/create

Create a new payment transaction.

**Request:**

```json
{
    "slug": "order-2024-12345",
    "amount": 2999.99,
    "method": "card",
    "customerName": "John Doe",
    "customerEmail": "john.doe@example.com",
    "customerPhone": "+8801712345678"
}
```

**Parameters:**

| Field | Type | Required | Description |
|---|---|---|---|
| `slug` | string | ✅ | Unique identifier in your system (max 128 chars) |
| `amount` | number | ✅ | Payment amount (must be > 0, up to 2 decimal places) |
| `method` | string | ✅ | Payment method: `card`, `mobile_banking`, `net_banking`, `wallet`, `bank_transfer`, `crypto` |
| `customerName` | string | ✅ | Customer's full name (max 255 chars) |
| `customerEmail` | string | ✅ | Customer's email address |
| `customerPhone` | string | ✅ | Customer's phone number with country code |

**Response (200):**

```json
{
    "success": true,
    "data": {
        "trxId": "EP-TXN-20240312-78901",
        "slug": "order-2024-12345",
        "amount": 2999.99,
        "currency": "BDT",
        "method": "card",
        "status": "pending",
        "customerName": "John Doe",
        "customerEmail": "john.doe@example.com",
        "customerPhone": "+8801712345678",
        "paymentUrl": "https://pay.easypayment.dev/checkout/EP-TXN-20240312-78901",
        "expiresAt": "2024-03-12T15:30:00Z",
        "createdAt": "2024-03-12T10:00:00Z"
    }
}
```

---

### GET /api/pay/verify/{trxId}

Verify the current status of a payment.

**Path Parameters:**

| Parameter | Type | Description |
|---|---|---|
| `trxId` | string | Transaction ID from Create Payment response |

**Response (200):**

```json
{
    "success": true,
    "data": {
        "trxId": "EP-TXN-20240312-78901",
        "slug": "order-2024-12345",
        "amount": 2999.99,
        "currency": "BDT",
        "method": "card",
        "status": "completed",
        "customerName": "John Doe",
        "customerEmail": "john.doe@example.com",
        "customerPhone": "+8801712345678",
        "cardLast4": "4242",
        "cardBrand": "visa",
        "paidAt": "2024-03-12T10:05:32Z",
        "createdAt": "2024-03-12T10:00:00Z"
    }
}
```

**Transaction Statuses:**

| Status | Description |
|---|---|
| `pending` | Payment created, awaiting customer action |
| `processing` | Payment is being processed |
| `completed` | Payment successfully completed |
| `failed` | Payment has failed |
| `refunded` | Payment fully refunded |
| `partial_refund` | Payment partially refunded |
| `cancelled` | Payment was cancelled |
| `expired` | Payment link expired without completion |

---

### POST /api/pay/refund

Initiate a full refund for a completed payment.

**Request:**

```json
{
    "trxId": "EP-TXN-20240312-78901"
}
```

**Response (200):**

```json
{
    "success": true,
    "data": {
        "refundId": "EP-RFD-20240312-45678",
        "trxId": "EP-TXN-20240312-78901",
        "amount": 2999.99,
        "currency": "BDT",
        "status": "processing",
        "refundMethod": "original",
        "estimatedCompletion": "2024-03-17T10:00:00Z",
        "initiatedAt": "2024-03-12T12:00:00Z"
    }
}
```

**Refund Processing Times:**

| Payment Method | Processing Time |
|---|---|
| Card | 3-5 business days |
| Mobile Banking | 1-2 business days |
| Bank Transfer | 5-7 business days |

---

### GET /api/merchant/me

Retrieve the authenticated merchant's profile.

**Response (200):**

```json
{
    "success": true,
    "data": {
        "merchantId": "MCH-2024-001",
        "businessName": "TechStore BD",
        "businessEmail": "admin@techstorebd.com",
        "businessPhone": "+8801812345678",
        "businessAddress": "123 Gulshan Avenue, Dhaka 1212, Bangladesh",
        "website": "https://techstorebd.com",
        "status": "active",
        "tier": "professional",
        "currency": "BDT",
        "kycStatus": "verified",
        "webhookUrl": "https://techstorebd.com/webhooks/easypayment",
        "webhookEnabled": true,
        "createdAt": "2023-06-15T08:00:00Z"
    }
}
```

---

### GET /api/merchant/methods

Get available payment methods for your account.

**Response (200):**

```json
{
    "success": true,
    "data": [
        {
            "code": "card",
            "name": "Credit/Debit Card",
            "status": "active",
            "currencies": ["BDT", "USD"],
            "minAmount": 10.00,
            "maxAmount": 500000.00,
            "feePercent": 2.5,
            "description": "Visa, Mastercard, and AMEX cards"
        }
    ]
}
```

---

### GET /api/merchant/transactions

Get a paginated list of transactions.

**Query Parameters:**

| Parameter | Type | Default | Description |
|---|---|---|---|
| `page` | integer | 1 | Page number |
| `limit` | integer | 20 | Results per page (max: 100) |
| `status` | string | — | Filter by status |
| `method` | string | — | Filter by payment method |
| `fromDate` | string | — | Filter from date (ISO 8601) |
| `toDate` | string | — | Filter to date (ISO 8601) |
| `sort` | string | createdAt | Sort field: `createdAt` or `amount` |
| `order` | string | desc | Sort order: `asc` or `desc` |

**Response (200):**

```json
{
    "success": true,
    "data": {
        "transactions": [
            {
                "trxId": "EP-TXN-20240312-78901",
                "slug": "order-2024-12345",
                "amount": 2999.99,
                "currency": "BDT",
                "method": "card",
                "status": "completed",
                "customerName": "John Doe",
                "customerEmail": "john.doe@example.com",
                "paidAt": "2024-03-12T10:05:32Z",
                "createdAt": "2024-03-12T10:00:00Z"
            }
        ],
        "pagination": {
            "page": 1,
            "limit": 20,
            "totalRecords": 156,
            "totalPages": 8,
            "hasNextPage": true,
            "hasPrevPage": false
        }
    }
}
```

---

### POST /api/merchant/webhook

Test your webhook endpoint by sending a sample event.

**Request:**

```json
{
    "eventType": "payment.completed",
    "payload": {
        "trxId": "EP-TXN-20240312-78901",
        "slug": "order-2024-12345",
        "amount": 2999.99,
        "currency": "BDT",
        "method": "card",
        "status": "completed",
        "customerName": "John Doe",
        "customerEmail": "john.doe@example.com"
    }
}
```

**Response (200):**

```json
{
    "success": true,
    "data": {
        "webhookId": "ep_wh_test_9f8e7d6c5b4a",
        "eventType": "payment.completed",
        "sentAt": "2024-03-12T12:30:00Z",
        "webhookUrl": "https://techstorebd.com/webhooks/easypayment",
        "responseStatus": 200,
        "responseTime": 245,
        "signature": "sha256=a1b2c3d4e5f6..."
    }
}
```

---

## 🔗 Webhook Setup Guide

Webhooks allow Easy Payment to notify your server in real-time when payment events occur. This is more reliable than polling the Verify Payment endpoint.

### Configuration

1. Go to your **Merchant Dashboard** → **Settings** → **Webhooks**
2. Enter your webhook URL (must be HTTPS)
3. Copy the **Webhook Secret** — you'll need it for signature verification
4. Enable webhooks

### Webhook Event Structure

When an event occurs, Easy Payment sends a POST request to your configured URL:

```json
{
    "event": "payment.completed",
    "data": {
        "trxId": "EP-TXN-20240312-78901",
        "slug": "order-2024-12345",
        "amount": 2999.99,
        "currency": "BDT",
        "method": "card",
        "status": "completed",
        "customerName": "John Doe",
        "customerEmail": "john.doe@example.com",
        "customerPhone": "+8801712345678",
        "paidAt": "2024-03-12T10:05:32Z"
    },
    "timestamp": "2024-03-12T10:05:32Z",
    "merchantId": "MCH-2024-001"
}
```

### Signature Verification

Every webhook includes two headers for verification:

| Header | Description |
|---|---|
| `X-EasyPay-Signature` | HMAC-SHA256 signature of the request body (format: `sha256=<hash>`) |
| `X-EasyPay-Timestamp` | Unix timestamp when the webhook was sent |

**Verification steps:**

1. Extract the signature from `X-EasyPay-Signature` header
2. Compute HMAC-SHA256 of the **raw request body** using your webhook secret
3. Compare the computed hash with the received hash using **timing-safe comparison**
4. Verify the timestamp is within 5 minutes of the current time (prevents replay attacks)
5. If any check fails, respond with `401 Unauthorized`

**Example verification (Node.js):**

```javascript
const crypto = require('crypto');

function verifySignature(payload, signature, secret) {
    const receivedHash = signature.replace('sha256=', '');
    const expectedHash = crypto
        .createHmac('sha256', secret)
        .update(payload, 'utf8')
        .digest('hex');
    return crypto.timingSafeEqual(
        Buffer.from(receivedHash, 'hex'),
        Buffer.from(expectedHash, 'hex')
    );
}
```

### Webhook Event Types

| Event | Description | Trigger |
|---|---|---|
| `payment.completed` | Payment successfully completed | Customer completes payment |
| `payment.failed` | Payment failed | Payment processing fails |
| `payment.refunded` | Payment refunded | Refund is processed |
| `payment.cancelled` | Payment cancelled | Payment is cancelled by merchant or customer |

### Best Practices

1. **Always verify signatures** — Never process unverified webhooks
2. **Respond quickly** — Always return HTTP 200 within 10 seconds
3. **Process asynchronously** — Do heavy processing after responding
4. **Handle duplicates** — Webhooks may be sent more than once; use `trxId` for idempotency
5. **Use HTTPS** — Your webhook URL must use TLS encryption
6. **Log everything** — Keep logs for debugging and audit purposes
7. **Implement retry logic** — If your server is down, Easy Payment will retry up to 5 times with exponential backoff

### Retry Schedule

If your endpoint returns a non-200 status, Easy Payment will retry:

| Attempt | Delay |
|---|---|
| 1st retry | 1 minute |
| 2nd retry | 5 minutes |
| 3rd retry | 15 minutes |
| 4th retry | 1 hour |
| 5th retry | 6 hours |

### Example Webhook Handlers

Ready-to-use webhook handlers are included in the `examples/` directory:

- **Node.js**: `examples/webhook-handler.js` (Express.js)
- **PHP**: `examples/webhook-handler.php` (Plain PHP)
- **Python**: `examples/webhook-handler.py` (Flask)

---

## ⚠️ Error Codes Reference

All errors follow a consistent JSON structure:

```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human-readable description of the error"
    }
}
```

### Authentication Errors

| Code | HTTP Status | Description |
|---|---|---|
| `AUTH_INVALID_CREDENTIALS` | 401 | Invalid merchant ID or API key |
| `AUTH_UNAUTHORIZED` | 401 | Missing or invalid authentication headers |
| `AUTH_TOKEN_EXPIRED` | 401 | Bearer token has expired |
| `AUTH_TOKEN_INVALID` | 401 | Bearer token is malformed or invalid |

### Payment Errors

| Code | HTTP Status | Description |
|---|---|---|
| `DUPLICATE_SLUG` | 400 | A payment with this slug already exists |
| `INVALID_PAYMENT_METHOD` | 400 | The specified payment method is not available |
| `PAYMENT_METHOD_INACTIVE` | 400 | The payment method is not active for your account |
| `REFUND_NOT_ALLOWED` | 400 | This transaction cannot be refunded |
| `TXN_NOT_FOUND` | 404 | Transaction with the given ID was not found |
| `TXN_ALREADY_REFUNDED` | 400 | This transaction has already been refunded |

### Validation Errors

| Code | HTTP Status | Description |
|---|---|---|
| `VALIDATION_ERROR` | 422 | Request body validation failed (see `details` array) |

Validation errors include a `details` array with per-field messages:

```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Invalid request body",
        "details": [
            {
                "field": "amount",
                "message": "Amount must be greater than 0"
            },
            {
                "field": "customerEmail",
                "message": "Invalid email format"
            }
        ]
    }
}
```

### Webhook Errors

| Code | HTTP Status | Description |
|---|---|---|
| `WEBHOOK_URL_NOT_SET` | 400 | No webhook URL configured in merchant settings |
| `WEBHOOK_DELIVERY_FAILED` | 502 | Failed to deliver webhook to the configured URL |

### Server Errors

| Code | HTTP Status | Description |
|---|---|---|
| `INTERNAL_ERROR` | 500 | An unexpected server error occurred |
| `SERVICE_UNAVAILABLE` | 503 | The API is temporarily unavailable |

---

## ⏱️ Rate Limiting

API requests are rate-limited based on your merchant tier:

| Tier | Requests/Minute | Recommended For |
|---|---|---|
| **Standard** | 60 | Small businesses, startups |
| **Professional** | 300 | Growing businesses |
| **Enterprise** | 1,000 | Large businesses, high-volume |

### Rate Limit Headers

Every API response includes rate limit information:

| Header | Description |
|---|---|
| `X-RateLimit-Limit` | Maximum requests allowed per window |
| `X-RateLimit-Remaining` | Requests remaining in current window |
| `X-RateLimit-Reset` | UTC epoch timestamp when the window resets |

### Rate Limit Exceeded

When you exceed the rate limit, the API returns:

```
HTTP/1.1 429 Too Many Requests
```

```json
{
    "success": false,
    "error": {
        "code": "RATE_LIMIT_EXCEEDED",
        "message": "API rate limit exceeded. Please retry after 45 seconds."
    }
}
```

### Best Practices

- **Implement exponential backoff** when receiving 429 responses
- **Cache responses** when possible to reduce API calls
- **Use webhooks** instead of polling for payment status updates
- **Batch operations** when possible to reduce the number of API calls
- **Monitor `X-RateLimit-Remaining`** to proactively manage your usage

---

## 📝 cURL Examples

### Create Payment

```bash
curl -X POST https://api.easypayment.dev/api/pay/create \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-API-Key: epk_live_9a8b7c6d5e4f3g2h1i0j" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "slug": "order-2024-12345",
    "amount": 2999.99,
    "method": "card",
    "customerName": "John Doe",
    "customerEmail": "john.doe@example.com",
    "customerPhone": "+8801712345678"
  }'
```

### Verify Payment

```bash
curl -X GET https://api.easypayment.dev/api/pay/verify/EP-TXN-20240312-78901 \
  -H "Accept: application/json" \
  -H "X-API-Key: epk_live_9a8b7c6d5e4f3g2h1i0j" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Refund Payment

```bash
curl -X POST https://api.easypayment.dev/api/pay/refund \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-API-Key: epk_live_9a8b7c6d5e4f3g2h1i0j" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "trxId": "EP-TXN-20240312-78901"
  }'
```

---

## 📄 License

This project is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.

---

## 🆘 Support

- **Documentation**: [https://docs.easypayment.dev](https://docs.easypayment.dev)
- **API Support**: api-support@easypayment.dev
- **Status Page**: [https://status.easypayment.dev](https://status.easypayment.dev)
- **GitHub Issues**: [https://github.com/easypayment/integrations/issues](https://github.com/easypayment/integrations/issues)
