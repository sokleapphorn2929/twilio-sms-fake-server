<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fake Twilio Server Credentials
    |--------------------------------------------------------------------------
    |
    | These are the credentials the fake server accepts. Set them to the same
    | values your application uses in its "testing" environment. When you
    | switch your application to the real Twilio API, these values are no
    | longer used.
    |
    */

    'account_sid' => env('TWILIO_ACCOUNT_SID', 'AC00000000000000000000000000000000'),

    'auth_token' => env('TWILIO_AUTH_TOKEN', 'fake-auth-token'),

    /*
    |--------------------------------------------------------------------------
    | API Key Authentication (Optional)
    |--------------------------------------------------------------------------
    |
    | Real Twilio also accepts an API Key SID + Secret instead of the Account
    | SID + Auth Token. Leave these empty to disable API key authentication.
    |
    */

    'api_key' => env('TWILIO_API_KEY'),

    'api_secret' => env('TWILIO_API_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Default Sender
    |--------------------------------------------------------------------------
    |
    | When a request uses MessagingServiceSid without From, real Twilio picks
    | a sender from the Messaging Service's sender pool. The fake server uses
    | this number instead.
    |
    */

    'default_from' => env('TWILIO_FROM', '+15005550006'),

    'default_messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),

    /*
    |--------------------------------------------------------------------------
    | Billing Simulation
    |--------------------------------------------------------------------------
    */

    'cost_per_segment' => (float) env('TWILIO_FAKE_COST_PER_SEGMENT', 0.019),

    /*
    |--------------------------------------------------------------------------
    | Behaviour Toggles
    |--------------------------------------------------------------------------
    |
    | Keep require_auth enabled so tests catch missing/invalid credentials.
    | JSON is rejected by the real Messages endpoint, so it is rejected here
    | as well by default.
    |
    */

    'require_auth' => (bool) env('TWILIO_FAKE_REQUIRE_AUTH', true),

    'allow_json' => (bool) env('TWILIO_FAKE_ALLOW_JSON', false),

];
