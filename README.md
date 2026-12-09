# Fake Twilio Server

A local fake of the Twilio Programmable Messaging REST API, built with Laravel.
It is designed so the same application code can talk to either this fake server
or the official Twilio API by changing only the base URL and credentials.

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Fake server configuration](#fake-server-configuration)
- [Running the server](#running-the-server)
- [Testing with Postman](#testing-with-postman)
- [API endpoints](#api-endpoints)
- [Authentication](#authentication)
- [Sending a message](#sending-a-message)
- [Message response](#message-response)
- [Error responses](#error-responses)
- [Using it from your SMS package](#using-it-from-your-sms-package)
- [Switching to official Twilio](#switching-to-official-twilio)
- [Dashboard](#dashboard)
- [Testing](#testing)
- [Database](#database)
- [Limitations](#limitations)
- [License](#license)

## Features

- Twilio-compatible message endpoints and paths.
- HTTP Basic Auth using Account SID + Auth Token, or API Key + Secret.
- `application/x-www-form-urlencoded` request handling, matching Twilio.
- Twilio-style `201 Created` message responses.
- Twilio-style error responses with `code`, `message`, `more_info`, and `status`.
- `From` and `MessagingServiceSid` support.
- SMS segment calculation for GSM-7 and UCS-2 messages.
- Fake wallet with balance, spending, and SMS segment purchase simulation.
- Message create, fetch, list, update, and delete endpoints.
- Balance endpoint.
- Feature tests covering the Twilio contract.

## Requirements

- PHP 8.2+
- Composer
- A database supported by Laravel (SQLite, PostgreSQL, MySQL, etc.)

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

For a quick SQLite setup:

```bash
touch database/database.sqlite
```

Make sure `.env` uses SQLite:

```dotenv
DB_CONNECTION=sqlite
```

Then run the migrations:

```bash
php artisan migrate
```

## Fake server configuration

Add these values to this project's `.env`:

```dotenv
# Fake Twilio credentials accepted by this server
TWILIO_ACCOUNT_SID=AC00000000000000000000000000000000
TWILIO_AUTH_TOKEN=fake-auth-token
TWILIO_FROM=+15005550006

# Optional API Key authentication
TWILIO_API_KEY=
TWILIO_API_SECRET=

# Optional default Messaging Service
TWILIO_MESSAGING_SERVICE_SID=

# Fake server behaviour
TWILIO_FAKE_REQUIRE_AUTH=true
TWILIO_FAKE_ALLOW_JSON=false
TWILIO_FAKE_COST_PER_SEGMENT=0.019
```

| Variable | Description |
| --- | --- |
| `TWILIO_ACCOUNT_SID` | Account SID accepted by the fake server. |
| `TWILIO_AUTH_TOKEN` | Auth Token accepted by the fake server. |
| `TWILIO_API_KEY` / `TWILIO_API_SECRET` | Optional API Key credentials. |
| `TWILIO_FROM` | Sender used when a request only sends `MessagingServiceSid`. |
| `TWILIO_MESSAGING_SERVICE_SID` | Optional default Messaging Service SID. |
| `TWILIO_FAKE_REQUIRE_AUTH` | Keep `true` so tests catch missing credentials. |
| `TWILIO_FAKE_ALLOW_JSON` | Keep `false`; real Twilio rejects JSON for this endpoint. |
| `TWILIO_FAKE_COST_PER_SEGMENT` | Cost deducted from the fake wallet per segment. |

The application that calls this server must use the same fake credentials in its
testing environment.

## Running the server

```bash
php artisan serve
```

The server is available at:

```text
http://127.0.0.1:8000
```

The dashboard is at:

```text
http://127.0.0.1:8000/
```

## Testing with Postman

A ready-to-import Postman collection and environment are included:

```text
postman/Fake-Twilio-Server.postman_collection.json
postman/Fake-Twilio-Server.postman_environment.json
```

### Import into Postman

1. Start the fake server with `php artisan serve --port=8000`.
2. Open Postman.
3. Click **Import**.
4. Import both JSON files from the `postman/` directory.
5. Select the **Fake Twilio Server** environment in the top-right environment
   selector.

### Run the requests

Run the requests in this order:

1. **Messages → Create Message (SMS)**
2. **Messages → Fetch Message**
3. **Messages → List Messages**
4. **Messages → Redact Message Body**
5. **Messages → Delete Message**
6. **Wallet → Get Balance**

The create request saves the returned message SID to the collection variable
`messageSid`. The fetch, redact, and delete requests use that variable
automatically.

You can also open the **Messages** folder and click **Run** to execute the whole
folder with the Collection Runner.

### Important Postman settings

- **Auth:** the collection uses Basic Auth with:
  - Username: `{{accountSid}}`
  - Password: `{{authToken}}`
- **Body:** message creation must use **x-www-form-urlencoded**.
  - Do not use **raw JSON**.
  - Do not use **form-data**.
- **Content-Type:** Postman sets
  `application/x-www-form-urlencoded` automatically when you choose the
  x-www-form-urlencoded body type.

The **Expected Errors** folder contains two intentional failure tests:

- **Create Message - JSON Request (400)** returns Twilio error `21604`.
- **Create Message - No Auth (401)** returns Twilio error `20003`.

### Switching the Postman environment to official Twilio

Edit the environment values:

```text
baseUrl     = https://api.twilio.com
accountSid  = your real Account SID
authToken   = your real Auth Token
from        = your real Twilio sender number
```

The request paths and bodies stay the same.

## API endpoints

The paths match the official Twilio API:

```text
POST   /2010-04-01/Accounts/{AccountSid}/Messages.json
GET    /2010-04-01/Accounts/{AccountSid}/Messages.json
GET    /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
POST   /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
DELETE /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
GET    /2010-04-01/Accounts/{AccountSid}/Balance.json
```

The legacy `/api/2010-04-01/...` paths still work as aliases. New
configurations should use the paths without `/api`, because the official Twilio
API does not have that prefix.

## Authentication

Requests must use HTTP Basic Auth.

Account SID + Auth Token:

```text
username: AC00000000000000000000000000000000
password: fake-auth-token
```

API Key + Secret is also supported:

```text
username: SK00000000000000000000000000000000
password: your-api-secret
```

The `AccountSid` in the URL must match `TWILIO_ACCOUNT_SID`.

## Sending a message

### cURL

```bash
curl -X POST \
  "http://127.0.0.1:8000/2010-04-01/Accounts/${TWILIO_ACCOUNT_SID}/Messages.json" \
  -u "${TWILIO_ACCOUNT_SID}:${TWILIO_AUTH_TOKEN}" \
  --data-urlencode "From=${TWILIO_FROM}" \
  --data-urlencode "To=+15551234567" \
  --data-urlencode "Body=Hello from the fake Twilio server"
```

### Laravel HTTP client

```php
use Illuminate\Support\Facades\Http;

$baseUrl = rtrim(config('services.twilio.base_url'), '/');
$accountSid = config('services.twilio.account_sid');

$response = Http::withBasicAuth(
    $accountSid,
    config('services.twilio.auth_token'),
)->asForm()->post(
    "{$baseUrl}/2010-04-01/Accounts/{$accountSid}/Messages.json",
    [
        'From' => config('services.twilio.from'),
        'To' => $to,
        'Body' => $body,
    ],
);

$message = $response->throw()->json();

$sid = $message['sid'];
$status = $message['status'];
```

### Request parameters

| Parameter | Required | Description |
| --- | --- | --- |
| `To` | Yes | Recipient phone number. |
| `From` | Yes, unless `MessagingServiceSid` is used | Sender phone number or sender ID. |
| `MessagingServiceSid` | Yes, unless `From` is used | Messaging Service SID. |
| `Body` | Yes, unless `MediaUrl` or `ContentSid` is used | Message text. |
| `MediaUrl` | No | Media URL or array of media URLs. |
| `ContentSid` | No | Content template SID. |
| `StatusCallback` | No | Stored but not called by the fake server. |

> **Important:** real Twilio requires `application/x-www-form-urlencoded`.
> Sending JSON returns Twilio error `21604`, and the fake server behaves the
> same way.

## Message response

A successful create request returns `201 Created`:

```json
{
  "account_sid": "AC00000000000000000000000000000000",
  "api_version": "2010-04-01",
  "body": "Hello from the fake Twilio server",
  "date_created": "Wed, 09 Dec 2026 04:10:51 +0000",
  "date_sent": "Wed, 09 Dec 2026 04:10:51 +0000",
  "date_updated": "Wed, 09 Dec 2026 04:10:51 +0000",
  "direction": "outbound-api",
  "error_code": null,
  "error_message": null,
  "from": "+15005550006",
  "num_media": "0",
  "num_segments": "1",
  "price": null,
  "price_unit": null,
  "messaging_service_sid": null,
  "sid": "SMf0fa212e5ab93107485ddf7fb0862707",
  "status": "queued",
  "subresource_uris": {
    "media": "/2010-04-01/Accounts/AC00000000000000000000000000000000/Messages/SMf0fa212e5ab93107485ddf7fb0862707/Media.json"
  },
  "to": "+15551234567",
  "uri": "/2010-04-01/Accounts/AC00000000000000000000000000000000/Messages/SMf0fa212e5ab93107485ddf7fb0862707.json"
}
```

Notes:

- `price` and `price_unit` are `null` immediately after creation, matching real
  Twilio.
- Messages sent with `From` start as `queued`.
- Messages sent with `MessagingServiceSid` and no `From` start as `accepted`,
  with `num_segments` set to `"0"` until a sender is assigned.

## Error responses

Errors use Twilio's error shape:

```json
{
  "code": 21604,
  "message": "The destination 'To' phone number is required to send an SMS",
  "more_info": "https://www.twilio.com/docs/errors/21604",
  "status": 400
}
```

| Code | HTTP | Meaning |
| --- | --- | --- |
| `20003` | `401` | Invalid credentials or Account SID. |
| `21211` | `400` | Invalid `To` phone number. |
| `21602` | `400` | Missing `Body`, `MediaUrl`, and `ContentSid`. |
| `21603` | `400` | Missing `From` and `MessagingServiceSid`. |
| `21604` | `400` | Missing `To`, or JSON request instead of form data. |
| `20404` | `404` | Message SID not found. |
| `20005` | `402` | Fake account has insufficient balance. |

## Using it from your SMS package

Your SMS package should keep the Twilio base URL in configuration and send
requests with Basic Auth and form data.

Example configuration:

```php
// config/services.php
'twilio' => [
    'base_url' => env('TWILIO_BASE_URL', 'https://api.twilio.com'),
    'account_sid' => env('TWILIO_ACCOUNT_SID'),
    'auth_token' => env('TWILIO_AUTH_TOKEN'),
    'from' => env('TWILIO_FROM'),
],
```

Example request:

```php
use Illuminate\Support\Facades\Http;

$baseUrl = rtrim(config('services.twilio.base_url'), '/');
$accountSid = config('services.twilio.account_sid');

return Http::withBasicAuth(
    $accountSid,
    config('services.twilio.auth_token'),
)->asForm()->post(
    "{$baseUrl}/2010-04-01/Accounts/{$accountSid}/Messages.json",
    [
        'From' => config('services.twilio.from'),
        'To' => $to,
        'Body' => $body,
    ],
)->throw()->json();
```

### Testing against the fake server

Use these values in your application's testing environment:

```dotenv
TWILIO_BASE_URL=http://127.0.0.1:8000
TWILIO_ACCOUNT_SID=AC00000000000000000000000000000000
TWILIO_AUTH_TOKEN=fake-auth-token
TWILIO_FROM=+15005550006
```

These must match the fake server's own `.env`.

## Switching to official Twilio

Change only the base URL and credentials:

```dotenv
TWILIO_BASE_URL=https://api.twilio.com
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your-real-auth-token
TWILIO_FROM=+1xxxxxxxxxx
```

The request path, form encoding, authentication scheme, and response shape stay
the same, so the package does not need separate fake and production code paths.

### Official PHP SDK note

If your package uses `twilio/sdk` directly, the SDK hardcodes
`https://api.twilio.com` in `Twilio\Rest\ApiBase`. It does not read a base URL
from the environment.

- Production with official Twilio works normally with real credentials.
- Testing that SDK against this fake server requires a custom
  `Twilio\Http\Client` or a wrapper.

If your package uses Laravel's `Http` client or its own HTTP abstraction, the
base URL approach works directly.

## Dashboard

Open `http://127.0.0.1:8000/` to see:

- The fake account balance.
- Remaining SMS segments.
- Total segments sent.
- Cost incurred.
- A purchase form where you enter the number of SMS segments you want, and
  the amount to pay is calculated automatically using
  `TWILIO_FAKE_COST_PER_SEGMENT`.
- Recent outbound messages, including the price charged for each message.

## Testing

```bash
php artisan test
```

The test suite uses an in-memory SQLite database, so it does not touch your
configured application database.

Coverage includes:

- Basic Auth and API Key authentication.
- Form-encoded message creation.
- JSON rejection.
- Twilio error codes.
- `From` and `MessagingServiceSid`.
- Long-message segment billing.
- Message fetch, list, update, and delete.
- Balance endpoint.
- Insufficient balance handling.
- Legacy `/api` path compatibility.

## Database

The fake server stores messages in `sms_messages` and wallet data in
`sms_wallets`.

`sms_messages` includes the Twilio response fields needed to return realistic
payloads:

```text
account_sid, sid, to, from, messaging_service_sid, body, api_version,
direction, status, num_segments, num_media, price, price_unit, error_code,
error_message, status_callback, content_sid, media_urls, date_sent
```

`sms_wallets` uses `decimal(12,5)` precision so per-segment cost such as
`0.019` is not rounded to `0.02`.

## Limitations

- Messages stay in `queued` or `accepted` status; delivery webhooks are not
  simulated.
- `StatusCallback` is accepted and stored but not called.
- Media URLs are accepted and counted, but media files are not downloaded.
- There is no real phone number provisioning, trial verification, or carrier
  delivery.
- The wallet is a local simulation, not a real Twilio balance.

## License

This project is built on the Laravel framework and is open-sourced software
licensed under the [MIT license](https://opensource.org/licenses/MIT).
