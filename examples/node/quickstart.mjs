// SMSVAR API quick start: buy a number, wait for the SMS code, then finish or cancel the order.
//
// Usage (Node.js 18+, no packages):
//   export SMSVAR_API_KEY="your-api-key"
//   node quickstart.mjs                         # list platforms and their category_id
//   node quickstart.mjs CATEGORY_ID MAX_PRICE   # e.g. 3 40 = WhatsApp, at most 40 TRY
//
// Docs: https://smsvar.com/en/sms-verification-api
// This script buys a real number with your balance after you confirm.
// With SMSVAR_API_KEY=sandbox nothing is charged: the number is fictional and a code arrives after about 15 seconds.

import { createInterface } from "node:readline/promises";
import { argv, env, exit, stdin, stdout } from "node:process";

const BASE = env.SMSVAR_API_BASE || "https://smsvar.com/api/";
const WAIT_SECONDS = 300; // cancel if no code arrives within 5 minutes (cancelling is allowed from minute 2 to 10)
const POLL_SECONDS = 5;

async function api(path, params = {}) {
  const url = new URL(BASE + path);
  for (const [k, v] of Object.entries({ ...params, lang: "en" })) url.searchParams.set(k, String(v));
  const res = await fetch(url, { headers: { "User-Agent": "smsvar-quickstart/1.0" } });
  return res.json(); // error responses are JSON too (HTTP 403 for restricted accounts)
}

function fail(message) {
  console.error(message);
  exit(1);
}

const sleep = (seconds) => new Promise((resolve) => setTimeout(resolve, seconds * 1000));

if (argv.length < 4) {
  console.log("Platforms (category_id  name):");
  for (const c of (await api("getCategories")).slice(0, 30)) {
    console.log(`  ${String(c.id).padStart(6)}  ${c.name}`);
  }
  console.log("\nUsage: node quickstart.mjs CATEGORY_ID MAX_PRICE");
  exit(0);
}

const key = (env.SMSVAR_API_KEY || "").trim();
if (!key) fail("Set SMSVAR_API_KEY first (Profile page of the panel).");
const categoryId = Number(argv[2]);
const maxPrice = Number(argv[3]);
if (!Number.isInteger(categoryId) || !Number.isFinite(maxPrice)) {
  fail("CATEGORY_ID must be a number and MAX_PRICE a price like 40 or 39.90.");
}

const balance = await api(`${key}/getBalance`);
if (balance.error) fail(balance.message || balance.error);
console.log(`Balance: ${balance.balance} TRY`);

const countries = (await api(`getServicesLive/${categoryId}`)).filter((c) => Number(c.stock) > 0);
if (!countries.length) fail("No country is in stock for this platform right now.");
// Recommended countries first (1 is best), then the cheapest.
const rank = (c) => c.recommended ?? Number.MAX_SAFE_INTEGER;
countries.sort((a, b) => rank(a) - rank(b) || a.price - b.price);
const choice = countries[0];
const price = Number(choice.price);
console.log(`Country: ${choice.name} (service_id ${choice.id}), ${price.toFixed(2)} TRY, stock ${choice.stock}`);
if (price > maxPrice) fail(`The price is above your limit of ${maxPrice.toFixed(2)} TRY.`);

const rl = createInterface({ input: stdin, output: stdout });
const answer = (await rl.question("Buy this number? [y/N] ")).trim().toLowerCase();
rl.close();
if (answer !== "y") exit(0);

const order = await api(`${key}/getNumber/${choice.id}`, { max_price: maxPrice });
if (!order.success) fail(order.message || order.error || "Could not get a number.");
const orderId = order.number_id;
console.log(`Number: +${order.number} (order ${orderId})`);

const started = Date.now();
while (Date.now() - started < WAIT_SECONDS * 1000) {
  await sleep(POLL_SECONDS);
  const sms = await api(`${key}/getMessage/${orderId}`);
  if (sms.status === 1) {
    console.log("Code:", sms.code);
    await api(`${key}/finishActivation/${orderId}`);
    exit(0);
  }
  if (sms.status === -1) fail("The order was cancelled or expired; the price went back to your balance.");
}

const result = await api(`${key}/cancelNumber/${orderId}`);
console.log(result.message || result.error || "Cancel request sent.");
