<?php

use App\Http\Controllers\TwilioMessageController;
use App\Http\Middleware\AuthenticateTwilio;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fake Twilio REST API
|--------------------------------------------------------------------------
|
| These routes intentionally match the real Twilio API path exactly:
|
|   POST /2010-04-01/Accounts/{AccountSid}/Messages.json
|
| The legacy /api/... prefix is kept as an alias so existing test
| configurations keep working while you migrate the base URL.
|
*/

$registerTwilioRoutes = static function (string $prefix = ''): void {
    Route::prefix($prefix)
        ->middleware(AuthenticateTwilio::class)
        ->group(function (): void {
            Route::post('/2010-04-01/Accounts/{AccountSid}/Messages.json', [TwilioMessageController::class, 'store']);
            Route::get('/2010-04-01/Accounts/{AccountSid}/Messages.json', [TwilioMessageController::class, 'index']);
            Route::get('/2010-04-01/Accounts/{AccountSid}/Messages/{MessageSid}.json', [TwilioMessageController::class, 'show']);
            Route::post('/2010-04-01/Accounts/{AccountSid}/Messages/{MessageSid}.json', [TwilioMessageController::class, 'update']);
            Route::delete('/2010-04-01/Accounts/{AccountSid}/Messages/{MessageSid}.json', [TwilioMessageController::class, 'destroy']);
            Route::get('/2010-04-01/Accounts/{AccountSid}/Balance.json', [TwilioMessageController::class, 'balance']);
        });
};

$registerTwilioRoutes();
$registerTwilioRoutes('api');
