<?php

namespace Tests\Feature;

use App\Models\SmsMessage;
use App\Models\SmsWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwilioFakeServerTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT_SID = 'AC00000000000000000000000000000000';

    private const AUTH_TOKEN = 'test-auth-token';

    private const FROM = '+15005550006';

    private const TO = '+15551234567';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'twilio.account_sid' => self::ACCOUNT_SID,
            'twilio.auth_token' => self::AUTH_TOKEN,
            'twilio.api_key' => null,
            'twilio.api_secret' => null,
            'twilio.default_from' => self::FROM,
            'twilio.default_messaging_service_sid' => null,
            'twilio.cost_per_segment' => 0.019,
            'twilio.require_auth' => true,
            'twilio.allow_json' => false,
        ]);
    }

    public function test_create_message_requires_basic_auth(): void
    {
        $response = $this->post($this->messagesEndpoint(), [
            'To' => self::TO,
            'From' => self::FROM,
            'Body' => 'Hello',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('code', 20003)
            ->assertJsonPath('status', 401);
    }

    public function test_create_message_rejects_wrong_credentials(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, 'wrong-token')
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(401)
            ->assertJsonPath('code', 20003);
    }

    public function test_create_message_returns_a_real_twilio_message_payload(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello from the fake Twilio server',
            ]);

        $response->assertCreated()
            ->assertJsonPath('account_sid', self::ACCOUNT_SID)
            ->assertJsonPath('api_version', '2010-04-01')
            ->assertJsonPath('to', self::TO)
            ->assertJsonPath('from', self::FROM)
            ->assertJsonPath('body', 'Hello from the fake Twilio server')
            ->assertJsonPath('direction', 'outbound-api')
            ->assertJsonPath('status', 'queued')
            ->assertJsonPath('num_media', '0')
            ->assertJsonPath('num_segments', '1')
            ->assertJsonPath('error_code', null)
            ->assertJsonPath('error_message', null)
            ->assertJsonStructure([
                'account_sid',
                'api_version',
                'body',
                'date_created',
                'date_sent',
                'date_updated',
                'direction',
                'error_code',
                'error_message',
                'from',
                'num_media',
                'num_segments',
                'price',
                'price_unit',
                'messaging_service_sid',
                'sid',
                'status',
                'subresource_uris' => ['media'],
                'to',
                'uri',
            ]);

        $this->assertNull($response->json('price'));
        $this->assertStringStartsWith('SM', $response->json('sid'));
        $this->assertSame(34, strlen($response->json('sid')));
        $this->assertSame(
            '/2010-04-01/Accounts/'.self::ACCOUNT_SID.'/Messages/'.$response->json('sid').'.json',
            $response->json('uri')
        );

        $this->assertDatabaseHas('sms_messages', [
            'sid' => $response->json('sid'),
            'account_sid' => self::ACCOUNT_SID,
            'to' => self::TO,
            'from' => self::FROM,
            'status' => 'queued',
        ]);

        $message = SmsMessage::where('sid', $response->json('sid'))->firstOrFail();
        $this->assertSame('0.01900', (string) $message->cost_usd);
    }

    public function test_missing_to_returns_twilio_error_21604(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'From' => self::FROM,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('code', 21604)
            ->assertJsonPath('status', 400);
    }

    public function test_missing_from_returns_twilio_error_21603(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('code', 21603);
    }

    public function test_missing_body_returns_twilio_error_21602(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('code', 21602);
    }

    public function test_json_requests_are_rejected_like_real_twilio(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->postJson($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('code', 21604);

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_messaging_service_sid_is_supported(): void
    {
        $messagingServiceSid = 'MG00000000000000000000000000000000';

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'MessagingServiceSid' => $messagingServiceSid,
                'Body' => 'Hello from a messaging service',
            ]);

        $response->assertCreated()
            ->assertJsonPath('messaging_service_sid', $messagingServiceSid)
            ->assertJsonPath('from', self::FROM)
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('num_segments', '0')
            ->assertJsonPath('date_sent', null);
    }

    public function test_api_key_credentials_are_supported(): void
    {
        config([
            'twilio.api_key' => 'SK00000000000000000000000000000000',
            'twilio.api_secret' => 'api-secret',
        ]);

        $response = $this->withBasicAuth('SK00000000000000000000000000000000', 'api-secret')
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello with an API key',
            ]);

        $response->assertCreated();
    }

    public function test_long_body_is_billed_per_segment(): void
    {
        SmsWallet::create([
            'balance_usd' => 142.50,
            'total_segments_sent' => 0,
            'cost_incurred_usd' => 0,
        ]);

        $body = str_repeat('a', 161);

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => $body,
            ]);

        $response->assertCreated()
            ->assertJsonPath('num_segments', '2');

        $wallet = SmsWallet::firstOrFail();

        $this->assertSame(2, $wallet->total_segments_sent);
        $this->assertSame('142.46200', (string) $wallet->balance_usd);
        $this->assertSame('0.03800', (string) $wallet->cost_incurred_usd);
    }

    public function test_fetch_message_matches_create_response(): void
    {
        $sid = $this->sendMessage()['sid'];

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->getJson($this->messagesBase().'/'.$sid.'.json');

        $response->assertOk()
            ->assertJsonPath('sid', $sid)
            ->assertJsonPath('to', self::TO)
            ->assertJsonPath('num_segments', '1');
    }

    public function test_fetch_unknown_message_returns_20404(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->getJson($this->messagesBase().'/SM00000000000000000000000000000000.json');

        $response->assertStatus(404)
            ->assertJsonPath('code', 20404);
    }

    public function test_update_message_can_redact_the_body(): void
    {
        $sid = $this->sendMessage('Body to redact')['sid'];

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesBase().'/'.$sid.'.json', [
                'Body' => '',
            ]);

        $response->assertOk()
            ->assertJsonPath('sid', $sid)
            ->assertJsonPath('body', '');

        $this->assertDatabaseHas('sms_messages', [
            'sid' => $sid,
            'body' => '',
        ]);
    }

    public function test_delete_message_returns_204_and_removes_the_message(): void
    {
        $sid = $this->sendMessage()['sid'];

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->deleteJson($this->messagesBase().'/'.$sid.'.json');

        $response->assertNoContent();

        $this->assertDatabaseMissing('sms_messages', ['sid' => $sid]);
    }

    public function test_list_messages_returns_twilio_list_envelope(): void
    {
        $this->sendMessage();
        $this->sendMessage();

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->getJson($this->messagesEndpoint().'?PageSize=1&Page=0');

        $response->assertOk()
            ->assertJsonPath('page', 0)
            ->assertJsonPath('page_size', 1)
            ->assertJsonPath('start', 0)
            ->assertJsonPath('end', 0)
            ->assertJsonCount(1, 'messages')
            ->assertJsonStructure([
                'first_page_uri',
                'end',
                'previous_page_uri',
                'messages',
                'uri',
                'page_size',
                'start',
                'next_page_uri',
                'page',
            ]);
    }

    public function test_balance_endpoint_returns_twilio_balance_shape(): void
    {
        SmsWallet::create([
            'balance_usd' => 142.50,
            'total_segments_sent' => 0,
            'cost_incurred_usd' => 0,
        ]);

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->getJson('/2010-04-01/Accounts/'.self::ACCOUNT_SID.'/Balance.json');

        $response->assertOk()
            ->assertJsonPath('account_sid', self::ACCOUNT_SID)
            ->assertJsonPath('balance', '142.50')
            ->assertJsonPath('currency', 'USD');
    }

    public function test_insufficient_balance_returns_20005_and_does_not_create_message(): void
    {
        SmsWallet::create([
            'balance_usd' => 0,
            'total_segments_sent' => 0,
            'cost_incurred_usd' => 0,
        ]);

        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(402)
            ->assertJsonPath('code', 20005);

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_legacy_api_prefix_still_works(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post('/api'.$this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello from the legacy path',
            ]);

        $response->assertCreated();
    }

    public function test_wrong_account_sid_is_rejected(): void
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post('/2010-04-01/Accounts/AC11111111111111111111111111111111/Messages.json', [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => 'Hello',
            ]);

        $response->assertStatus(401)
            ->assertJsonPath('code', 20003);
    }

    /**
     * @return array<string, mixed>
     */
    private function sendMessage(string $body = 'Hello'): array
    {
        $response = $this->withBasicAuth(self::ACCOUNT_SID, self::AUTH_TOKEN)
            ->post($this->messagesEndpoint(), [
                'To' => self::TO,
                'From' => self::FROM,
                'Body' => $body,
            ]);

        $response->assertCreated();

        return $response->json();
    }

    private function messagesEndpoint(): string
    {
        return $this->messagesBase().'.json';
    }

    private function messagesBase(): string
    {
        return '/2010-04-01/Accounts/'.self::ACCOUNT_SID.'/Messages';
    }
}
