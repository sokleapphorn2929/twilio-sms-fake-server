# Fake Twilio Server

This project is a local fake of the Twilio Programmable Messaging REST API. It
is designed so that the same application code can talk to either this server or
the real Twilio API by changing only the base URL and credentials.

## Endpoints

The paths match Twilio exactly:

```text
POST   /2010-04-01/Accounts/{AccountSid}/Messages.json
GET    /2010-04-01/Accounts/{AccountSid}/Messages.json
GET    /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
POST   /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
DELETE /2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json
GET    /2010-04-01/Accounts/{AccountSid}/Balance.json
```

The old `/api/2010-04-01/...` paths also work as an alias, so existing test
configurations do not break immediately.

## Fake server configuration

These values live in this project's `.env`:

```dotenv
TWILIO_ACCOUNT_SID=AC00000000000000000000000000000000
TWILIO_AUTH_TOKEN=fake-auth-token
TWILIO_FROM=+15005550006
TWILIO_MESSAGING_SERVICE_SID=
TWILIO_FAKE_REQUIRE_AUTH=true
TWILIO_FAKE_ALLOW_JSON=false
TWILIO_FAKE_COST_PER_SEGMENT=0.019
```

`TWILIO_ACCOUNT_SID` and `TWILIO_AUTH_TOKEN` are the credentials the fake server
will accept. Set the same values in the application that calls the fake server.

## Application configuration: fake vs official

In the application that uses your SMS service package, keep the path the same
and change only the host and credentials.

### Testing against the fake server

```dotenv
TWILIO_BASE_URL=http://127.0.0.1:8000
TWILIO_ACCOUNT_SID=AC00000000000000000000000000000000
TWILIO_AUTH_TOKEN=fake-auth-token
TWILIO_FROM=+15005550006
```

### Production with official Twilio

```dotenv
TWILIO_BASE_URL=https://api.twilio.com
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your-real-auth-token
TWILIO_FROM=+1xxxxxxxxxx
```

When switching, the only changes are `TWILIO_BASE_URL`, the credentials, and
the sender number. The request path, request encoding, auth scheme, and
response shape stay the same.

## Request requirements

Real Twilio requires these details, and the fake server now enforces them too:

- **HTTP Basic Auth** using Account SID + Auth Token, or API Key SID + Secret.
- **`application/x-www-form-urlencoded`** body. JSON is rejected with Twilio
  error `21604`, just like the real Messages endpoint.
- **`To`** is required.
- **`From` or `MessagingServiceSid`** is required.
- **`Body`, `MediaUrl`, or `ContentSid`** is required.

Example using Laravel's HTTP client:

```php
use Illuminate\Support\Facades\Http;

$response = Http::withBasicAuth(
    config('services.twilio.account_sid'),
    config('services.twilio.auth_token'),
)->asForm()->post(
    config('services.twilio.base_url')
        .'/2010-04-01/Accounts/'.config('services.twilio.account_sid').'/Messages.json',
    [
        'To' => $to,
        'From' => config('services.twilio.from'),
        'Body' => $body,
    ],
);
```

The same example against official Twilio only changes `base_url` and the
credentials.

## Response compatibility

The fake response now includes the same fields as a Twilio Message resource:

```text
account_sid, api_version, body, date_created, date_sent, date_updated,
direction, error_code, error_message, from, num_media, num_segments, price,
price_unit, messaging_service_sid, sid, status, subresource_uris, to, uri
```

Note that real Twilio returns `price: null` and `price_unit: null` immediately
after creating a message. Pricing is populated later, after the message is
processed.

Errors use Twilio's error shape:

```json
{
  "code": 21604,
  "message": "The destination 'To' phone number is required to send an SMS",
  "more_info": "https://www.twilio.com/docs/errors/21604",
  "status": 400
}
```

## Official PHP SDK caveat

If your application uses `twilio/sdk` directly, the SDK hardcodes
`https://api.twilio.com` in `Twilio\Rest\ApiBase`. The SDK does not read a base
URL from the environment.

- Production with official Twilio works normally with real credentials.
- Testing the same SDK against this fake server requires injecting a custom
  `Twilio\Http\Client` (or wrapping the SDK).

If your SMS package uses Laravel's `Http` client or its own HTTP abstraction,
the base URL approach works without any special handling.

## Running the tests

```bash
php artisan test
```

The feature tests cover authentication, form encoding, Twilio error codes,
message creation, fetching, listing, balance, insufficient funds, and the
legacy `/api` path.
