# SMSVAR SMS Verification API

Buy virtual phone numbers and receive SMS verification codes from your own code, bot or AI assistant.
The website, the Telegram bot and this API share the same account, balance, prices and refund rules.

**[Documentation](https://smsvar.com/en/sms-verification-api)** ·
**[OpenAPI 3.1](https://smsvar.com/openapi.json)** ·
**[Official SDKs](#official-sdks)** ·
**[MCP server](#mcp-server-for-ai-assistants)** ·
**[Get an API key](https://smsvar.com/en/register)**

```
GET https://smsvar.com/api/{API_KEY}/getNumber/{service_id}?max_price=40&lang=en

{"success":true,"title":"Number Received!","message":"Number purchased successfully.","number_id":123456,"number":"6281234567890","price":27.26,"expires_at":1796413472}
```

## Contents

- [Quick start](#quick-start)
- [Test mode](#test-mode)
- [Official SDKs](#official-sdks)
- [How an order works](#how-an-order-works)
- [Endpoints](#endpoints)
- [Order rules](#order-rules)
- [Errors](#errors)
- [MCP server for AI assistants](#mcp-server-for-ai-assistants)
- [Examples](#examples)
- [FAQ](#faq)
- [Security](#security)
- [Support](#support)

## Quick start

1. Try it for free with the key `sandbox` (see [Test mode](#test-mode)), or [create an account](https://smsvar.com/en/register), top up your balance and copy your API key from the **Profile** page of the panel.
2. Run an example. Each one lists the platforms when you give no arguments, and asks before it buys anything.

```bash
export SMSVAR_API_KEY="sandbox"                 # or your API key

python3 examples/python/quickstart.py          # list platforms and their category_id
python3 examples/python/quickstart.py 3 40     # WhatsApp (category 3), pay at most 40 TRY
```

The same flow is available in [PHP](examples/php/quickstart.php), [Node.js](examples/node/quickstart.mjs) and [cURL + jq](examples/curl/quickstart.sh).

## Test mode

Use `sandbox` as the API key to try every endpoint without an account or balance:

```
GET https://smsvar.com/api/sandbox/getNumber/1146?lang=en
```

- Numbers are fictional and nothing is charged. A code arrives about 15 seconds after purchase.
- The catalog, prices, order rules (cancel from minute 2 to 10, expiry at 20 minutes) and response shapes are the same as for live orders. Test responses carry `"sandbox": true`.
- The balance is 1000 TRY. `getActivations` returns sample orders; orders bought in test mode are not listed.
- Add `scenario` to `getNumber` for the other outcomes:

| `scenario` | Result |
|---|---|
| `no_sms` | No code arrives; cancel from minute 2 to 10, or the order expires at minute 20. |
| `no_numbers` | `error_code` `no_numbers` |
| `no_balance` | `error_code` `insufficient_balance` |
| `price_changed` | `error_code` `price_changed` with `new_price` |

## Official SDKs

Typed clients with the same methods in every language: list platforms and countries, buy with a price limit, wait for the code, cancel or finish, and stable error codes. Each one is a single package without extra dependencies where the language allows, and works in test mode with the key `sandbox`.

| Language | Repository | Install |
|---|---|---|
| Python 3.8+ | [smsvar-python](https://github.com/smsvar/smsvar-python) | `pip install smsvar` |
| Node.js 18+ / TypeScript | [smsvar-node](https://github.com/smsvar/smsvar-node) | `npm install smsvar` |
| PHP 7.4+ | [smsvar-php](https://github.com/smsvar/smsvar-php) | [Composer from GitHub](https://github.com/smsvar/smsvar-php#install) |
| Go 1.18+ | [smsvar-go](https://github.com/smsvar/smsvar-go) | `go get github.com/smsvar/smsvar-go` |
| C# / .NET Standard 2.0 | [smsvar-dotnet](https://github.com/smsvar/smsvar-dotnet) | [Project reference](https://github.com/smsvar/smsvar-dotnet#install) |
| Rust 1.85+ | [smsvar-rust](https://github.com/smsvar/smsvar-rust) | [Cargo from GitHub](https://github.com/smsvar/smsvar-rust#install) |
| Java 8+ / Android | [smsvar-java](https://github.com/smsvar/smsvar-java) | [JitPack](https://github.com/smsvar/smsvar-java#install) |

Other languages can generate a client from [`openapi.json`](openapi.json).

## How an order works

```
getCategories                      platforms (WhatsApp, Telegram…)       -> category_id
getServicesLive/{category_id}      countries with live price and stock   -> service_id
getNumber/{service_id}?max_price   buys the number                       -> number_id, number
getMessage/{number_id}             poll every 5–10 s until status is 1   -> code
finishActivation/{number_id}       closes the order after you use the code
cancelNumber/{number_id}           no code? cancel from minute 2 to 10 for a refund
```

- **Base URL:** `https://smsvar.com/api/`
- **Authentication:** the API key is the first part of the path: `/api/{API_KEY}/getBalance`
- **Requests:** HTTP GET, JSON responses
- **Currency:** Turkish lira (TRY)
- **Language:** messages (`title`, `message`, `error`) are in Turkish by default. Add `lang=en` to any request for English; `zh`, `pt` and `es` work too. Field names and `error_code` never change with the language, so build your logic on them.
- **User-Agent:** send one that names your application, for example `my-app/1.0`. Some libraries' default User-Agent can be blocked by the firewall.

## Endpoints

### Public (catalog)

| Endpoint | Description |
|---|---|
| `getCategories` | Platforms on sale, most used first. `id` is the `category_id`. |
| `getServicesLive/{category_id}` | Countries of one platform with live price and stock. `id` is the `service_id` you buy with. `recommended` ranks the countries where codes arrived most often in recent orders (1 is best). |
| `getServices/{category_id}` | Countries of one platform with the stored price and no stock. |
| `getServiceDetails/{service_id}` | Live price and stock of one country row, to check right before buying. |

### With an API key (account and orders)

| Endpoint | Description |
|---|---|
| `{API_KEY}/getBalance` | Balance and total spending (TRY). |
| `{API_KEY}/getServiceOffers/{service_id}` | Optional price options. `auto_price` is what you pay without a `tier`. |
| `{API_KEY}/getNumber/{service_id}` | Buys a number and charges the balance. Parameters: `max_price` (recommended), `tier` (optional). |
| `{API_KEY}/getMessage/{order_id}` | Order status and the code. `status` 0: waiting, 1: code received, -1: cancelled or expired. |
| `{API_KEY}/requestAnotherSms/{order_id}` | One more free SMS on the same number, while `can_repeat` is 1. |
| `{API_KEY}/finishActivation/{order_id}` | Closes an order that received its code. |
| `{API_KEY}/cancelNumber/{order_id}` | Cancels an order with no code and refunds it (minutes 2–10). |
| `{API_KEY}/getActivations` | Your orders, newest first. Page with `limit` (up to 500) and `offset`. |

Example responses for every endpoint are in the [documentation](https://smsvar.com/en/sms-verification-api#endpoints) and in [`openapi.json`](openapi.json).

### `max_price`

Prices come live from the supplier and can change between listing and buying. With `max_price`, if the live price is higher nothing is bought or charged, `error_code` is `price_changed` and the current price comes back in `new_price` (also in `yeni_fiyat` for older clients). Buy again with it as `max_price` to accept it:

```json
{"success":false,"title":"Could not get a number!","message":"The price has been updated: the new price is 29.80 ₺. Please try again.","error_code":"price_changed","yeni_fiyat":29.8,"new_price":29.8}
```

## Order rules

- An order expires **20 minutes** after purchase (`expires_at`). If no code arrives by then, it is cancelled and refunded to the balance automatically.
- An order with no code can be cancelled with `cancelNumber` **from 2 to 10 minutes** after purchase; the refund goes back to the balance at once.
- An order that has received a code cannot be cancelled or refunded.
- After a code arrives you can ask for one more free SMS on the same number (`requestAnotherSms`, while `can_repeat` is 1).
- Refunds go to the SMSVAR balance only.
- Call `getMessage` every 5–10 seconds. The supplier is asked at most every 5 seconds, so polling faster does not help.

## Errors

Every error response has a stable machine code in `error_code`. Branch on it, not on the text: the text depends on `lang` and is in `message` (`getNumber`, `cancelNumber`) or `error` (other endpoints).

```json
{"success":false,"title":"Could not get a number!","message":"Your balance is not enough. Price: 27.26 ₺, your balance: 10.00 ₺, missing: 17.26 ₺.","error_code":"insufficient_balance","price":27.26,"balance":10}
```

- Errors come back with **HTTP 200** and a JSON body.
- A restricted account gets **HTTP 403** with `error_code` `account_restricted` on every endpoint that takes a key.
- A short overload returns **HTTP 503** with a `Retry-After` header and `error_code` `temporarily_unavailable`. Repeat read-only calls after the wait; before repeating a purchase, check `getActivations`.

| `error_code` | Meaning and what to do |
|---|---|
| `invalid_api_key` | The key is wrong or was reset. Use the current key from the Profile page. |
| `account_restricted` | The account is restricted. Contact support. |
| `service_not_found` | Unknown `service_id`. Take it from `getServicesLive`. |
| `service_unavailable` | This offer cannot be bought through the API. Pick another country. |
| `no_numbers` | No number in that country right now. Pick another country or try again later. |
| `price_changed` | The live price is above `max_price`; nothing was charged. Buy again with `new_price` if you accept it. |
| `tier_unavailable` | The price option is gone. Refresh `getServiceOffers`. |
| `insufficient_balance` | The balance is lower than `price`; `balance` shows yours. Top up in the panel. |
| `temporarily_unavailable`, `internal_error` | Try again in a few minutes. After `internal_error` on `getNumber`, check `getActivations` before buying again. |
| `order_not_found` | No such order in this account. |
| `order_expired` | The order has expired. |
| `cancel_too_early` | Cancelling opens 2 minutes after purchase; `retry_after` gives the seconds left. |
| `cancel_window_closed` | 10 minutes have passed. An order with no code is refunded automatically when it expires. |
| `already_completed` | The code has arrived, so the order cannot be cancelled. |
| `already_cancelled` | The order is already cancelled. |
| `cancel_not_allowed`, `cancel_failed` | The order cannot be cancelled right now. Check it with `getMessage`. |
| `finish_not_allowed` | Only orders with a code can be finished. |
| `repeat_not_available`, `repeat_failed` | Another SMS cannot be requested for this order. |
| `not_supported`, `invalid_parameter` | The request is not supported for this order, or a parameter is not valid. |

New codes may be added; treat an unknown code as a general failure.

## MCP server for AI assistants

Assistants that support the Model Context Protocol (Claude, ChatGPT, Cursor, VS Code and others) can connect to SMSVAR directly. Ask "get a German number for WhatsApp and wait for the code" and the assistant finds the platform and country, asks you about the price, buys the number and reads the code.

- **URL:** `https://smsvar.com/mcp`
- **Transport:** Streamable HTTP, JSON-RPC 2.0
- **Authentication:** `Authorization: Bearer {API_KEY}`. Catalog tools work without a key.
- **Test mode:** `Authorization: Bearer sandbox` (or the URL `https://smsvar.com/mcp/sandbox`) runs every tool with fictional numbers and no charge.

**Claude Code**

```bash
claude mcp add --transport http smsvar https://smsvar.com/mcp --header "Authorization: Bearer YOUR_API_KEY"
```

**Cursor** (`~/.cursor/mcp.json`) and **VS Code** (`.vscode/mcp.json`): see [`mcp/`](mcp/).

**Claude and ChatGPT custom connectors** do not take headers, so the key goes in the URL. This URL contains your key; do not share it:

```
https://smsvar.com/mcp/YOUR_API_KEY
```

| Tool | Description |
|---|---|
| `list_platforms` | Search platforms. No key needed. |
| `list_countries` | Countries of a platform with live price and stock, recommended first. No key needed. |
| `get_price` | Live price and stock of one country row. No key needed. |
| `get_price_options` | Optional price options. |
| `get_balance` | Balance and total spending. |
| `buy_number` | Buys a number. `max_price` is required. |
| `get_sms` | Reads the code: waiting, received or cancelled. |
| `request_another_sms` | One more free SMS on the same number. |
| `finish_order` | Closes an order that received its code. |
| `cancel_order` | Cancels an order with no code and refunds it (minutes 2–10). |
| `list_orders` | Orders, newest first. |

`buy_number` spends your balance and cannot run without `max_price`; if the live price is higher, nothing is bought. Assistants usually ask for your approval before running it; turn on automatic approval only in setups you trust.

## Examples

| File | Requirements |
|---|---|
| [`examples/python/quickstart.py`](examples/python/quickstart.py) | Python 3.8+, `requests` |
| [`examples/php/quickstart.php`](examples/php/quickstart.php) | PHP 7.4+ |
| [`examples/node/quickstart.mjs`](examples/node/quickstart.mjs) | Node.js 18+ (no packages) |
| [`examples/curl/quickstart.sh`](examples/curl/quickstart.sh) | bash, curl, jq |

Every example does the same thing:

1. Shows your balance.
2. Lists the countries of the platform you chose and picks the best recommended country in stock (or the cheapest one).
3. Asks for confirmation, then buys the number with `max_price`.
4. Polls `getMessage` every 5 seconds. When the code arrives it prints it and calls `finishActivation`.
5. If no code arrives within 5 minutes, it cancels the order with `cancelNumber` and the price goes back to your balance.

**With your API key these examples buy real numbers with your balance.** Run them with `SMSVAR_API_KEY=sandbox` first: nothing is charged and a code arrives after about 15 seconds.

## FAQ

**Is there a sandbox?**
Yes: use `sandbox` as the API key. Numbers are fictional, a code arrives after about 15 seconds and nothing is charged. See [Test mode](#test-mode).

**Is there a rate limit?**
There is no fixed limit. Polling `getMessage` every 5–10 seconds is enough. Excessive request rates can be blocked by the firewall, and a short overload returns HTTP 503 with `Retry-After`.

**Are there webhooks?**
Not at the moment. Poll `getMessage` for the code.

**Which currency is used?**
Turkish lira (TRY). You can top up in the panel by card or cryptocurrency.

**Do the website, the Telegram bot and the API share one account?**
Yes: the same balance and the same order list. A number bought through the API also shows up in the panel.

## Security

- Anyone who has your API key can buy numbers with your balance. Keep it in an environment variable or a secret store, never in code you commit.
- The key is part of the URL, so be careful where URLs get written down (server logs, error reports).
- If the key leaks, reset it on the Profile page; the old key stops working at once.
- To report a security issue, see [SECURITY.md](SECURITY.md).

## Support

- Website: [smsvar.com](https://smsvar.com/en/)
- Email: info@smsvar.com
- Contact page: [smsvar.com/en/contact](https://smsvar.com/en/contact)

## Türkçe

SMSVAR API'si ile kendi yazılımınızdan, botunuzdan ya da yapay zekâ asistanınızdan numara alabilir ve SMS onay kodlarını okuyabilirsiniz. Türkçe belge: **[smsvar.com/sms-onay-api](https://smsvar.com/sms-onay-api)**. Yanıt mesajları varsayılan olarak Türkçedir; `lang` parametresi göndermeyin ya da `lang=tr` yazın. Ücretsiz denemek için API anahtarı yerine `sandbox` yazın.

## License

The examples and the OpenAPI definition in this repository are released under the [MIT License](LICENSE). Use of the SMSVAR service is subject to the [terms of use](https://smsvar.com/en/terms).
