# AI Lead-Gen Chatbot (`ai-lead-gen-chat`)

A standalone, lightweight, and decoupled conversational AI lead-generation chatbot for WordPress. It uses OpenAI-compatible tool calling (`capture_lead`) to qualify visitors and dispatches captured leads to **any external CRM, automation tool (n8n, Zapier, Make), or custom REST endpoint** via HMAC-signed JSON webhooks.

---

## Key Features

* **100% Standalone & CRM-Agnostic:** Works independently without requiring any companion WordPress plugin. Connect it to HubSpot, Salesforce, n8n, Zapier, Make, or your own backend API.
* **OpenAI-Compatible LLM Integration:** Supports OpenAI, OpenRouter, or any OpenAI-compatible `/chat/completions` endpoint (including self-hosted models like Ollama).
* **Structured Tool Calling (`capture_lead`):** Automatically extracts visitor contact details (`name`, `email`, `phone`, `company`, `message`) during natural conversation and dispatches a single structured lead event.
* **Zero Local Lead Storage (Privacy-First):** Stores **no** visitor records or personal data in local database tables. Only anonymous integer counters (`total_chats`, `total_leads_sent`) are saved in `wp_options`.
* **Cryptographic Webhook Security:** Signs every outbound JSON payload using `HMAC-SHA256` (`X-AILGC-Signature: sha256=...`) with a unique delivery UUID (`X-AILGC-Delivery`) for replay protection and authenticity verification.
* **Pre-Chat Visitor Identification & Consent:** Captures the visitor's name upfront before starting the chat and enforces configurable GDPR/consent checkbox validation.
* **Abuse Protection & XSS Safety:** Built-in IP-based sliding-window rate limiting (`429 Retry-After`) and strict `textContent` DOM rendering on the frontend to prevent XSS injection from LLM responses.
* **WP-CLI Support:** Includes built-in CLI commands for testing webhook connectivity and running chat diagnostics from the terminal.

---

## Requirements

* **WordPress:** 5.8 or higher
* **PHP:** 7.4 or higher
* **Composer:** Required for PSR-4 autoloading (`vendor/autoload.php`)
* **External Services:**
  * An OpenAI-compatible API key (e.g., OpenAI or OpenRouter)
  * Any external webhook URL capable of accepting `HTTP POST` JSON requests

---

## Installation

1. Upload or clone the `ai-lead-gen-chat` folder into `/wp-content/plugins/`.
2. Install Composer dependencies inside the plugin directory:
   ```bash
   cd wp-content/plugins/ai-lead-gen-chat
   composer install --no-dev --optimize-autoloader
   ```
3. Activate **AI Lead-Gen Chatbot** from the **Plugins** menu in WordPress Admin.

---

## Configuration

Navigate to **AI Lead-Gen Chatbot → Settings** in your WordPress Admin panel. All three tabs submit together in a single form.

### 1. AI & Prompt Tab

| Setting | Description | Default / Example |
| :--- | :--- | :--- |
| **API key** | Secret key for your LLM provider (never exposed to the browser). | `sk-...` |
| **API base URL** | Base URL without `/chat/completions`. | `https://api.openai.com/v1` or `https://openrouter.ai/api/v1` |
| **Model** | Model identifier supported by your API provider. | `gpt-4o-mini` |
| **Temperature** | Controls response randomness (`0` = focused, `2` = creative). | `0.7` |
| **Maximum response tokens** | Token cap per assistant reply (`64`–`8192`). | `500` |
| **Request timeout** | Timeout in seconds for LLM API calls (`5`–`120`). | `30` |
| **System prompt** | Instructions guiding the AI. Supports `{site_name}` placeholder. | Built-in lead-gen prompt |

### 2. Chat Widget Tab

* **Enable chat:** Toggles the floating footer launcher across the frontend.
* **Bot name, Greeting & Placeholder:** Customizes the chat header title, initial greeting bubble, and message input hint.
* **Accent color & Position:** Sets the primary theme hex color and screen placement (`bottom-right` or `bottom-left`).
* **Consent checkbox & Text:** Requires visitors to check the consent box before sending messages.

### 3. CRM & Security Tab

* **Webhook URL:** Any external HTTPS/HTTP endpoint that accepts `POST` JSON payloads (e.g., an n8n Webhook node, Zapier Catch Hook, HubSpot Workflow Webhook, or custom CRM endpoint).
* **Webhook secret:** Optional shared secret used to generate the `X-AILGC-Signature` HMAC header.
* **Webhook timeout:** Request timeout in seconds (`5`–`60`).
* **Rate limiting:** Maximum chat requests per visitor IP within the configured window (`0` to disable).

---

## Usage

### Floating Launcher
When **Enable chat** is active, the floating chat widget automatically renders in the site footer (`wp_footer`).

### Inline Shortcode
Embed the chat widget inline inside any page, post, or block editor layout:
```text
[ailgc_chat]
```
*(Note: Only one chat instance renders per page request; if the shortcode is present on a page, the floating footer launcher is automatically suppressed.)*

### Live Webhook Testing
1. Go to **AI Lead-Gen Chatbot → Dashboard**.
2. Under **Webhook live test**, click **Send test lead**.
3. Confirm the status banner shows: `The Lead CRM webhook responded with HTTP 200.` *(Test deliveries are excluded from production usage counters.)*

---

## Outbound Webhook Specification

Whenever a visitor provides their name and email or phone number, the AI invokes the `capture_lead` tool and the plugin dispatches an `HTTP POST` request to your configured **Webhook URL**.

### Request Headers

```http
Content-Type: application/json; charset=utf-8
Accept: application/json
User-Agent: AI-Lead-Gen-Chat/1.0.0
X-AILGC-Event: lead.captured
X-AILGC-Delivery: <uuid-v4>
X-AILGC-Signature: sha256=<hmac-sha256-hex>
```
*(Note: `X-AILGC-Signature` is included whenever a **Webhook secret** is configured.)*

### Request JSON Body

```json
{
  "event": "lead.captured",
  "delivery_id": "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d",
  "site_url": "https://example.com/",
  "plugin": {
    "name": "AI Lead-Gen Chatbot",
    "version": "1.0.0"
  },
  "lead": {
    "name": "Samsul Haq",
    "email": "visitor@example.com",
    "phone": "+16189995824",
    "company": "Acme Corp",
    "message": "Interested in pricing for custom setup.",
    "consent": 1
  },
  "meta": {
    "source": "ai-lead-gen-chat",
    "is_test": false,
    "sent_at": "2026-12-01T11:20:00+00:00",
    "ip_hash": "a3f8c91d04e2b710"
  }
}
```

### Verifying the HMAC Signature (Receiver Example)

Any receiving server can verify that the webhook genuinely originated from your WordPress site:

```php
$raw_body  = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_AILGC_SIGNATURE'] ?? '';
$expected  = 'sha256=' . hash_hmac('sha256', $raw_body, 'YOUR_WEBHOOK_SECRET');

if ($signature === '' || ! hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid webhook signature');
}
```

---

## WP-CLI Commands

Test webhook delivery and AI responses directly from the command line:

```bash
# Send a test lead to the configured webhook endpoint
wp ailgc test-webhook --email=qa@example.com

# Send a one-off prompt to the configured LLM
wp ailgc chat "What services do you offer?"
```

---

## Developer Hooks & Filters

| Hook | Type | Description |
| :--- | :--- | :--- |
| `ailgc_allow_private_webhook_hosts` | Filter | Return `true` to allow local/private IPs (`localhost`, `127.0.0.1`) for webhook URLs during local development. |
| `ailgc_lead_captured` | Action | Fires after a lead is successfully dispatched (`$lead`, `$result`, `$args`). |
| `ailgc_crm_webhook_payload` | Filter | Modify the JSON payload array before encoding and signing. |
| `ailgc_crm_webhook_url` | Filter | Dynamically override the destination webhook URL per lead. |
| `ailgc_system_prompt` | Filter | Customize the final system prompt sent to the LLM per request. |
| `ailgc_llm_tools` | Filter | Extend or customize the OpenAI function/tool definitions. |
| `ailgc_rate_limit` | Filter | Override the maximum request count per window. |
| `ailgc_client_ip` | Filter | Supply a trusted proxy header (e.g., `CF-Connecting-IP`) when behind Cloudflare or a reverse proxy. |