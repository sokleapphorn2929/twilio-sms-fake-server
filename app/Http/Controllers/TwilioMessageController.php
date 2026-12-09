<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use App\Models\SmsWallet;
use App\Support\TwilioErrorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TwilioMessageController extends Controller
{
    private const API_VERSION = '2010-04-01';

    /**
     * GSM-7 basic character set. Each character costs one septet.
     */
    private const GSM7_BASIC = '@£$¥èéùìòÇ'."\n".'Øø'."\r".'ÅåΔ_ΦΓΛΩΠΨΣΘΞ'."\x1B".'ÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';

    /**
     * GSM-7 extension characters. Each character costs two septets.
     */
    private const GSM7_EXTENDED = '^{}\\[~]|€';

    public function store(Request $request, string $accountSid): JsonResponse
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        if ($this->isJsonRequest($request)) {
            return $this->missingToResponse();
        }

        $to = $this->stringInput($request, 'To');

        if ($to === null || $to === '') {
            return $this->missingToResponse();
        }

        if (! $this->isValidRecipient($to)) {
            return TwilioErrorResponse::make(
                400,
                21211,
                "The 'To' number {$to} is not a valid phone number."
            );
        }

        $from = $this->stringInput($request, 'From');
        $fromProvided = $from !== null && $from !== '';
        $messagingServiceSid = $this->stringInput($request, 'MessagingServiceSid');

        if (! $fromProvided && ($messagingServiceSid === null || $messagingServiceSid === '')) {
            return TwilioErrorResponse::make(
                400,
                21603,
                "A 'From' or 'MessagingServiceSid' parameter is required to send a message."
            );
        }

        $body = $this->stringInput($request, 'Body');
        $mediaUrls = $this->mediaUrls($request);
        $contentSid = $this->stringInput($request, 'ContentSid');

        if (($body === null || $body === '')
            && count($mediaUrls) === 0
            && ($contentSid === null || $contentSid === '')) {
            return TwilioErrorResponse::make(400, 21602, 'Message body is required');
        }

        if (! $fromProvided) {
            $from = (string) config('twilio.default_from');
        }

        $segments = $this->segmentCount($body, count($mediaUrls), $contentSid);
        $cost = round($segments * (float) config('twilio.cost_per_segment'), 5);

        $message = DB::transaction(function () use (
            $accountSid,
            $to,
            $from,
            $body,
            $contentSid,
            $fromProvided,
            $messagingServiceSid,
            $segments,
            $cost,
            $mediaUrls,
            $request
        ) {
            $wallet = SmsWallet::query()->lockForUpdate()->first();

            if (! $wallet) {
                $wallet = SmsWallet::create([]);
            }

            if ((float) $wallet->balance_usd < $cost) {
                return false;
            }

            $wallet->decrement('balance_usd', $cost);
            $wallet->increment('total_segments_sent', $segments);
            $wallet->increment('cost_incurred_usd', $cost);

            $now = now();

            return SmsMessage::create([
                'account_sid' => $accountSid,
                'sid' => 'SM'.bin2hex(random_bytes(16)),
                'to' => $to,
                'from' => $from !== '' ? $from : null,
                'messaging_service_sid' => $messagingServiceSid
                    ?: (config('twilio.default_messaging_service_sid') ?: null),
                'body' => $body,
                'api_version' => self::API_VERSION,
                'direction' => 'outbound-api',
                'status' => $fromProvided ? 'queued' : 'accepted',
                // Twilio reports 0 segments for Messaging Service messages
                // until a sender has been assigned.
                'num_segments' => $fromProvided ? (string) $segments : '0',
                'num_media' => (string) count($mediaUrls),
                'price' => null,
                'price_unit' => null,
                'cost_usd' => $cost,
                'error_code' => null,
                'error_message' => null,
                'status_callback' => $this->stringInput($request, 'StatusCallback'),
                'content_sid' => $contentSid,
                'media_urls' => count($mediaUrls) > 0 ? $mediaUrls : null,
                'date_sent' => $fromProvided ? $now : null,
            ]);
        });

        if ($message === false) {
            return TwilioErrorResponse::make(
                402,
                20005,
                'Account not active',
                'The fake Twilio account has insufficient balance.'
            );
        }

        return response()->json($this->payload($message), 201);
    }

    public function show(string $accountSid, string $messageSid): JsonResponse
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        $message = $this->findMessage($accountSid, $messageSid);

        if (! $message) {
            return $this->notFoundResponse($messageSid);
        }

        return response()->json($this->payload($message));
    }

    public function index(Request $request, string $accountSid): JsonResponse
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        $pageSize = max(1, min((int) $request->input('PageSize', 50), 1000));
        $page = max(0, (int) $request->input('Page', 0));

        $query = SmsMessage::query();

        if ($to = $this->stringInput($request, 'To')) {
            $query->where('to', $to);
        }

        if ($from = $this->stringInput($request, 'From')) {
            $query->where('from', $from);
        }

        $total = (clone $query)->count();
        $messages = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->offset($page * $pageSize)
            ->limit($pageSize)
            ->get();

        $start = $page * $pageSize;
        $end = $messages->isEmpty() ? 0 : $start + $messages->count() - 1;
        $lastPage = $total === 0 ? 0 : (int) ceil($total / $pageSize) - 1;

        $uri = $this->listUri($accountSid, $pageSize, $page);

        return response()->json([
            'first_page_uri' => $this->listUri($accountSid, $pageSize, 0),
            'end' => $end,
            'previous_page_uri' => $page > 0 ? $this->listUri($accountSid, $pageSize, $page - 1) : null,
            'messages' => $messages->map(fn (SmsMessage $message) => $this->payload($message))->all(),
            'uri' => $uri,
            'page_size' => $pageSize,
            'start' => $start,
            'next_page_uri' => $page < $lastPage ? $this->listUri($accountSid, $pageSize, $page + 1) : null,
            'page' => $page,
        ]);
    }

    public function update(Request $request, string $accountSid, string $messageSid): JsonResponse
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        $message = $this->findMessage($accountSid, $messageSid);

        if (! $message) {
            return $this->notFoundResponse($messageSid);
        }

        if ($this->isJsonRequest($request)) {
            return TwilioErrorResponse::make(400, 21604, "The destination 'To' phone number is required to send an SMS");
        }

        if ($request->has('Body')) {
            $message->body = (string) $request->input('Body');
            $message->save();
        }

        return response()->json($this->payload($message));
    }

    public function destroy(string $accountSid, string $messageSid): Response
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        $message = $this->findMessage($accountSid, $messageSid);

        if (! $message) {
            return $this->notFoundResponse($messageSid);
        }

        $message->delete();

        return response()->noContent();
    }

    public function balance(string $accountSid): JsonResponse
    {
        if ($response = $this->guardAccount($accountSid)) {
            return $response;
        }

        $wallet = SmsWallet::firstOrCreate([]);

        return response()->json([
            'account_sid' => $accountSid,
            'balance' => number_format((float) $wallet->balance_usd, 2, '.', ''),
            'currency' => 'USD',
        ]);
    }

    private function guardAccount(string $accountSid): ?JsonResponse
    {
        if ($accountSid === (string) config('twilio.account_sid')) {
            return null;
        }

        return TwilioErrorResponse::make(
            401,
            20003,
            'Authentication Error - invalid username',
            'The AccountSid in the URL does not match the configured fake Twilio account.'
        );
    }

    private function findMessage(string $accountSid, string $messageSid): ?SmsMessage
    {
        $message = SmsMessage::query()->where('sid', $messageSid)->first();

        if (! $message) {
            return null;
        }

        if ($message->account_sid && $message->account_sid !== $accountSid) {
            return null;
        }

        return $message;
    }

    private function payload(SmsMessage $message): array
    {
        $accountSid = $message->account_sid ?: (string) config('twilio.account_sid');
        $resourceUri = '/'.self::API_VERSION.'/Accounts/'.$accountSid.'/Messages/'.$message->sid;

        return [
            'account_sid' => $accountSid,
            'api_version' => $message->api_version ?: self::API_VERSION,
            'body' => $message->body,
            'date_created' => $message->created_at?->toRfc2822String(),
            'date_sent' => $message->date_sent?->toRfc2822String(),
            'date_updated' => $message->updated_at?->toRfc2822String(),
            'direction' => $message->direction ?: 'outbound-api',
            'error_code' => $message->error_code,
            'error_message' => $message->error_message,
            'from' => $message->from,
            'num_media' => (string) ($message->num_media ?? '0'),
            'num_segments' => (string) ($message->num_segments ?? '1'),
            'price' => $message->price,
            'price_unit' => $message->price_unit,
            'messaging_service_sid' => $message->messaging_service_sid ?: null,
            'sid' => $message->sid,
            'status' => $message->status,
            'subresource_uris' => [
                'media' => $resourceUri.'/Media.json',
            ],
            'to' => $message->to,
            'uri' => $resourceUri.'.json',
        ];
    }

    private function listUri(string $accountSid, int $pageSize, int $page): string
    {
        return '/'.self::API_VERSION.'/Accounts/'.$accountSid.'/Messages.json?'
            .http_build_query(['PageSize' => $pageSize, 'Page' => $page]);
    }

    private function missingToResponse(): JsonResponse
    {
        return TwilioErrorResponse::make(
            400,
            21604,
            "The destination 'To' phone number is required to send an SMS"
        );
    }

    private function notFoundResponse(string $messageSid): JsonResponse
    {
        return TwilioErrorResponse::make(
            404,
            20404,
            "The requested resource {$messageSid} was not found"
        );
    }

    private function isJsonRequest(Request $request): bool
    {
        if (config('twilio.allow_json')) {
            return false;
        }

        return $request->isJson();
    }

    private function stringInput(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        if (is_array($value)) {
            return null;
        }

        return $value === null ? null : (string) $value;
    }

    /**
     * @return array<int, string>
     */
    private function mediaUrls(Request $request): array
    {
        $media = $request->input('MediaUrl');

        if ($media === null) {
            return [];
        }

        if (is_string($media)) {
            return [$media];
        }

        if (! is_array($media)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($url) => is_scalar($url) ? (string) $url : null,
            $media
        )));
    }

    private function isValidRecipient(string $to): bool
    {
        return (bool) preg_match('/^(?:[a-z]+:)?\+?[1-9]\d{6,14}$/i', $to);
    }

    private function segmentCount(?string $body, int $mediaCount, ?string $contentSid): int
    {
        if ($body === null || $body === '') {
            return 1;
        }

        $gsmLength = 0;
        $isGsm = true;

        foreach (mb_str_split($body) as $character) {
            if (str_contains(self::GSM7_BASIC, $character)) {
                $gsmLength += 1;
            } elseif (str_contains(self::GSM7_EXTENDED, $character)) {
                $gsmLength += 2;
            } else {
                $isGsm = false;
                break;
            }
        }

        if ($isGsm) {
            if ($gsmLength <= 160) {
                return 1;
            }

            return (int) ceil($gsmLength / 153);
        }

        $length = mb_strlen($body, 'UTF-8');

        if ($length <= 70) {
            return 1;
        }

        return (int) ceil($length / 67);
    }
}
