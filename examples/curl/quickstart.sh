#!/usr/bin/env bash
# SMSVAR API quick start: buy a number, wait for the SMS code, then finish or cancel the order.
#
# Usage (bash, curl, jq):
#   export SMSVAR_API_KEY="your-api-key"
#   ./quickstart.sh                         # list platforms and their category_id
#   ./quickstart.sh CATEGORY_ID MAX_PRICE   # e.g. 3 40 = WhatsApp, at most 40 TRY
#
# Docs: https://smsvar.com/en/sms-verification-api
# This script buys a real number with your balance after you confirm.
# With SMSVAR_API_KEY=sandbox nothing is charged: the number is fictional and a code arrives after about 15 seconds.
set -euo pipefail

BASE="${SMSVAR_API_BASE:-https://smsvar.com/api/}"
WAIT_SECONDS=300   # cancel if no code arrives within 5 minutes (cancelling is allowed from minute 2 to 10)
POLL_SECONDS=5

# api PATH [QUERY] -> JSON. Error responses are JSON too (HTTP 403 for restricted accounts).
api() {
  curl -sS --max-time 40 -A "smsvar-quickstart/1.0" "${BASE}$1?lang=en${2:+&$2}"
}

fail() {
  echo "$1" >&2
  exit 1
}

if [ $# -lt 2 ]; then
  echo "Platforms (category_id  name):"
  api getCategories | jq -r '.[:30][] | "  \(.id)  \(.name)"'
  echo
  echo "Usage: $0 CATEGORY_ID MAX_PRICE"
  exit 0
fi

KEY="${SMSVAR_API_KEY:-}"
[ -n "$KEY" ] || fail "Set SMSVAR_API_KEY first (Profile page of the panel)."
CATEGORY_ID="$1"
MAX_PRICE="$2"
[[ "$CATEGORY_ID" =~ ^[0-9]+$ && "$MAX_PRICE" =~ ^[0-9]+([.][0-9]+)?$ ]] \
  || fail "CATEGORY_ID must be a number and MAX_PRICE a price like 40 or 39.90."

balance=$(api "$KEY/getBalance")
if jq -e 'has("error")' <<<"$balance" >/dev/null; then
  fail "$(jq -r '.message // .error' <<<"$balance")"
fi
echo "Balance: $(jq -r .balance <<<"$balance") TRY"

# Recommended countries first (1 is best), then the cheapest; only countries in stock.
choice=$(api "getServicesLive/$CATEGORY_ID" \
  | jq -c '[.[] | select(.stock > 0)] | sort_by([(.recommended // 1000000), .price]) | first // empty')
[ -n "$choice" ] || fail "No country is in stock for this platform right now."
service_id=$(jq -r .id <<<"$choice")
price=$(jq -r .price <<<"$choice")
echo "Country: $(jq -r .name <<<"$choice") (service_id $service_id), $price TRY, stock $(jq -r .stock <<<"$choice")"
if jq -en --argjson p "$price" --argjson m "$MAX_PRICE" '$p > $m' >/dev/null; then
  fail "The price is above your limit of $MAX_PRICE TRY."
fi

read -r -p "Buy this number? [y/N] " answer
[[ "$answer" =~ ^[yY]$ ]] || exit 0

order=$(api "$KEY/getNumber/$service_id" "max_price=$MAX_PRICE")
jq -e '.success == true' <<<"$order" >/dev/null \
  || fail "$(jq -r '.message // .error // "Could not get a number."' <<<"$order")"
order_id=$(jq -r .number_id <<<"$order")
echo "Number: +$(jq -r .number <<<"$order") (order $order_id)"

started=$(date +%s)
while [ $(( $(date +%s) - started )) -lt "$WAIT_SECONDS" ]; do
  sleep "$POLL_SECONDS"
  sms=$(api "$KEY/getMessage/$order_id")
  status=$(jq -r '.status // 0' <<<"$sms")
  if [ "$status" = "1" ]; then
    echo "Code: $(jq -r .code <<<"$sms")"
    api "$KEY/finishActivation/$order_id" >/dev/null
    exit 0
  fi
  [ "$status" != "-1" ] || fail "The order was cancelled or expired; the price went back to your balance."
done

api "$KEY/cancelNumber/$order_id" | jq -r '.message // .error // "Cancel request sent."'
