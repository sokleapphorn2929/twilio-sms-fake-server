<?php

namespace App\Http\Middleware;

use App\Support\TwilioErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTwilio
{
    /**
     * Validate Twilio-style HTTP Basic authentication.
     *
     * Real Twilio accepts either:
     *   - Account SID + Auth Token
     *   - API Key SID + API Key Secret (with the Account SID in the URL)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $accountSid = (string) $request->route('AccountSid');
        $expectedAccountSid = (string) config('twilio.account_sid');

        if ($accountSid !== $expectedAccountSid) {
            return TwilioErrorResponse::make(
                401,
                20003,
                'Authentication Error - invalid username',
                'The AccountSid in the URL does not match the configured fake Twilio account.'
            );
        }

        if (! config('twilio.require_auth')) {
            return $next($request);
        }

        $username = $request->getUser();
        $password = $request->getPassword();

        if ($username === null || $password === null) {
            return TwilioErrorResponse::make(
                401,
                20003,
                'Authentication Error - invalid username',
                'HTTP Basic authentication is required.'
            );
        }

        if ($this->matchesAccountCredentials($username, $password)
            || $this->matchesApiKeyCredentials($username, $password)) {
            return $next($request);
        }

        return TwilioErrorResponse::make(
            401,
            20003,
            'Authentication Error - invalid username',
            'The AccountSid/AuthToken or API Key/Secret pair is invalid.'
        );
    }

    private function matchesAccountCredentials(string $username, string $password): bool
    {
        $accountSid = (string) config('twilio.account_sid');
        $authToken = (string) config('twilio.auth_token');

        return $accountSid !== ''
            && $authToken !== ''
            && hash_equals($accountSid, $username)
            && hash_equals($authToken, $password);
    }

    private function matchesApiKeyCredentials(string $username, string $password): bool
    {
        $apiKey = (string) config('twilio.api_key');
        $apiSecret = (string) config('twilio.api_secret');

        return $apiKey !== ''
            && $apiSecret !== ''
            && hash_equals($apiKey, $username)
            && hash_equals($apiSecret, $password);
    }
}
