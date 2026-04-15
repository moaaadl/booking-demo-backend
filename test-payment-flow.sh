#!/bin/bash

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# EVENTIFY PAYMENT FLOW TEST SCRIPT
# Tests: Reservation → Payment Intent → Payment Confirmation
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

set -e

API_URL="https://eventify-backend-6sws.onrender.com/api"
EMAIL="admin@admin.com"
PASSWORD="admin"
EVENT_ID="2"
NB_TICKETS="2"

echo "🔐 Step 1: Login and get authentication token..."
LOGIN_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
  -H "Content-Type: application/json" \
  -d "{
    \"email\": \"$EMAIL\",
    \"password\": \"$PASSWORD\"
  }")

echo "$LOGIN_RESPONSE" | jq .
TOKEN=$(echo "$LOGIN_RESPONSE" | jq -r '.data.token')

if [ -z "$TOKEN" ] || [ "$TOKEN" == "null" ]; then
  echo "❌ Login failed! Check credentials."
  echo "Response: $LOGIN_RESPONSE"
  exit 1
fi

echo "✅ Token received: ${TOKEN:0:20}..."
echo ""

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

echo "🎫 Step 2: Create a reservation for Event #$EVENT_ID..."
RESERVATION_RESPONSE=$(curl -s -X POST "$API_URL/reservations" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"evenement_id\": $EVENT_ID,
    \"nb_tickets\": $NB_TICKETS,
    \"methode_paiement\": \"stripe\"
  }")

echo "$RESERVATION_RESPONSE" | jq .
RESERVATION_ID=$(echo "$RESERVATION_RESPONSE" | jq -r '.data.id')
REFERENCE=$(echo "$RESERVATION_RESPONSE" | jq -r '.data.reference')
TOTAL_AMOUNT=$(echo "$RESERVATION_RESPONSE" | jq -r '.data.montant_total')

if [ -z "$RESERVATION_ID" ] || [ "$RESERVATION_ID" == "null" ]; then
  echo "❌ Reservation failed!"
  exit 1
fi

echo "✅ Reservation created!"
echo "   ID: $RESERVATION_ID"
echo "   Reference: $REFERENCE"
echo "   Total: $TOTAL_AMOUNT MAD"
echo ""

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

echo "💳 Step 3: Create Stripe payment intent..."
INTENT_RESPONSE=$(curl -s -X POST "$API_URL/payment/intent" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"reservation_id\": $RESERVATION_ID,
    \"type\": \"event\"
  }")

echo "$INTENT_RESPONSE" | jq .
PAYMENT_INTENT_ID=$(echo "$INTENT_RESPONSE" | jq -r '.payment_intent_id')
CLIENT_SECRET=$(echo "$INTENT_RESPONSE" | jq -r '.client_secret')

if [ -z "$PAYMENT_INTENT_ID" ] || [ "$PAYMENT_INTENT_ID" == "null" ]; then
  echo "❌ Payment intent creation failed!"
  echo "Response: $INTENT_RESPONSE"
  exit 1
fi

echo "✅ Payment intent created!"
echo "   Intent ID: $PAYMENT_INTENT_ID"
echo "   Client Secret: ${CLIENT_SECRET:0:30}..."
echo ""

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

echo "📋 SUMMARY"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "✅ Reservation created successfully"
echo "✅ Payment intent created successfully"
echo ""
echo "Next steps:"
echo "1. Use client_secret in Stripe.js on your frontend"
echo "2. Confirm payment with user's card"
echo "3. After payment, call:"
echo ""
echo "   POST /api/payment/confirm-stripe"
echo "   {\"payment_intent_id\": \"$PAYMENT_INTENT_ID\", \"reservation_id\": $RESERVATION_ID, \"type\": \"event\"}"
echo ""
echo "Test credentials:"
echo "  Email: $EMAIL"
echo "  Token: $TOKEN"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
