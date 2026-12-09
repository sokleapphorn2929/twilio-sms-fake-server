<?php

namespace Tests\Feature;

use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMessagePriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['twilio.cost_per_segment' => 0.019]);
    }

    public function test_recent_messages_table_shows_the_price_of_each_message(): void
    {
        SmsMessage::create([
            'account_sid' => 'AC00000000000000000000000000000000',
            'sid' => 'SM'.str_repeat('a', 32),
            'to' => '+15551234567',
            'from' => '+15005550006',
            'body' => 'Two segment message',
            'status' => 'queued',
            'num_segments' => '2',
            'cost_usd' => 0.038,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Price')
            ->assertSee('$0.038');
    }

    public function test_messages_without_a_stored_cost_fall_back_to_the_segment_price(): void
    {
        SmsMessage::create([
            'account_sid' => 'AC00000000000000000000000000000000',
            'sid' => 'SM'.str_repeat('b', 32),
            'to' => '+15551234567',
            'from' => '+15005550006',
            'body' => 'Legacy message without cost',
            'status' => 'queued',
            'num_segments' => '2',
            'cost_usd' => null,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('$0.038');
    }
}
