# MCP server setup

SMSVAR runs a remote MCP server at `https://smsvar.com/mcp` (Streamable HTTP, JSON-RPC 2.0).
Send your API key as `Authorization: Bearer YOUR_API_KEY`. Catalog tools (platforms, countries, prices) work without a key.
To try it without an account, use the key `sandbox`: every tool runs in test mode with fictional numbers, a code arrives after about 15 seconds and nothing is charged.

## Claude Code

```bash
claude mcp add --transport http smsvar https://smsvar.com/mcp --header "Authorization: Bearer YOUR_API_KEY"
```

## Cursor

Copy [`cursor.mcp.json`](cursor.mcp.json) to `~/.cursor/mcp.json` (or merge the `smsvar` entry into your existing file) and replace `YOUR_API_KEY`.

## VS Code

Copy [`vscode.mcp.json`](vscode.mcp.json) to `.vscode/mcp.json` in your workspace. VS Code asks for the key once and stores it securely, so the file contains no secret.

## Claude and ChatGPT custom connectors

Custom connectors in Claude (desktop and claude.ai) and ChatGPT do not take headers, so the key goes in the URL:

```
https://smsvar.com/mcp/YOUR_API_KEY
```

This URL contains your key; do not share it.

## Tools

| Tool | Key | Description |
|---|---|---|
| `list_platforms` | no | Search platforms. |
| `list_countries` | no | Countries of a platform with live price and stock, recommended first. |
| `get_price` | no | Live price and stock of one country row. |
| `get_price_options` | yes | Optional price options. |
| `get_balance` | yes | Balance and total spending. |
| `buy_number` | yes | Buys a number. `max_price` is required. |
| `get_sms` | yes | Reads the code: waiting, received or cancelled. |
| `request_another_sms` | yes | One more free SMS on the same number. |
| `finish_order` | yes | Closes an order that received its code. |
| `cancel_order` | yes | Cancels an order with no code and refunds it (minutes 2–10). |
| `list_orders` | yes | Orders, newest first. |

`buy_number` spends your balance and cannot run without `max_price`; if the live price is higher, nothing is bought. Assistants usually ask for your approval before running it; turn on automatic approval only in setups you trust.

Full documentation: [smsvar.com/en/sms-verification-api#mcp](https://smsvar.com/en/sms-verification-api#mcp)
