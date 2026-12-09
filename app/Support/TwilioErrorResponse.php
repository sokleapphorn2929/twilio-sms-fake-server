<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class TwilioErrorResponse
{
    /**
     * Build an error response using Twilio's REST API error shape.
     *
     * @see https://www.twilio.com/docs/errors
     */
    public static function make(int $status, int $code, string $message, ?string $detail = null): JsonResponse
    {
        $payload = [
            'code' => $code,
            'message' => $message,
            'more_info' => "https://www.twilio.com/docs/errors/{$code}",
            'status' => $status,
        ];

        if ($detail !== null) {
            $payload['detail'] = $detail;
        }

        return response()->json($payload, $status);
    }
}
