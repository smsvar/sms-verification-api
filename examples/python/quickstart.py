#!/usr/bin/env python3
"""SMSVAR API quick start: buy a number, wait for the SMS code, then finish or cancel the order.

Usage:
    export SMSVAR_API_KEY="your-api-key"
    python3 quickstart.py                         # list platforms and their category_id
    python3 quickstart.py CATEGORY_ID MAX_PRICE   # e.g. 3 40 = WhatsApp, at most 40 TRY

Docs: https://smsvar.com/en/sms-verification-api
This script buys a real number with your balance after you confirm.
With SMSVAR_API_KEY=sandbox nothing is charged: the number is fictional and a code arrives after about 15 seconds.
"""
import os
import sys
import time

import requests

BASE = os.environ.get("SMSVAR_API_BASE", "https://smsvar.com/api/")
WAIT_SECONDS = 300  # cancel if no code arrives within 5 minutes (cancelling is allowed from minute 2 to 10)
POLL_SECONDS = 5

session = requests.Session()
session.headers["User-Agent"] = "smsvar-quickstart/1.0"


def api(path, **params):
    params["lang"] = "en"
    r = session.get(BASE + path, params=params, timeout=40)
    return r.json()  # error responses are JSON too (HTTP 403 for restricted accounts)


def main():
    if len(sys.argv) < 3:
        print("Platforms (category_id  name):")
        for c in api("getCategories")[:30]:
            print(f"  {c['id']:>6}  {c['name']}")
        print("\nUsage: python3 quickstart.py CATEGORY_ID MAX_PRICE")
        return

    key = os.environ.get("SMSVAR_API_KEY", "").strip()
    if not key:
        sys.exit("Set SMSVAR_API_KEY first (Profile page of the panel).")
    try:
        category_id, max_price = int(sys.argv[1]), float(sys.argv[2])
    except ValueError:
        sys.exit("CATEGORY_ID must be a number and MAX_PRICE a price like 40 or 39.90.")

    balance = api(f"{key}/getBalance")
    if "error" in balance:
        sys.exit(balance.get("message") or balance["error"])
    print(f"Balance: {balance['balance']} TRY")

    countries = [c for c in api(f"getServicesLive/{category_id}") if int(c.get("stock") or 0) > 0]
    if not countries:
        sys.exit("No country is in stock for this platform right now.")
    # Recommended countries first (1 is best), then the cheapest.
    countries.sort(key=lambda c: (c.get("recommended") or float("inf"), float(c["price"])))
    choice = countries[0]
    price = float(choice["price"])
    print(f"Country: {choice['name']} (service_id {choice['id']}), {price:.2f} TRY, stock {choice['stock']}")
    if price > max_price:
        sys.exit(f"The price is above your limit of {max_price:.2f} TRY.")

    if input("Buy this number? [y/N] ").strip().lower() != "y":
        return

    order = api(f"{key}/getNumber/{choice['id']}", max_price=max_price)
    if not order.get("success"):
        sys.exit(order.get("message") or order.get("error") or "Could not get a number.")
    order_id = order["number_id"]
    print(f"Number: +{order['number']} (order {order_id})")

    started = time.time()
    while time.time() - started < WAIT_SECONDS:
        time.sleep(POLL_SECONDS)
        sms = api(f"{key}/getMessage/{order_id}")
        if sms.get("status") == 1:
            print("Code:", sms["code"])
            api(f"{key}/finishActivation/{order_id}")
            return
        if sms.get("status") == -1:
            sys.exit("The order was cancelled or expired; the price went back to your balance.")

    result = api(f"{key}/cancelNumber/{order_id}")
    print(result.get("message") or result.get("error") or "Cancel request sent.")


if __name__ == "__main__":
    main()
