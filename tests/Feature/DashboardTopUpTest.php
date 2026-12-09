<?php

namespace Tests\Feature;

use App\Models\SmsWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTopUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['twilio.cost_per_segment' => 0.019]);
    }

    public function test_dashboard_shows_segment_purchase_form_and_calculated_cost(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Purchase SMS Segments')
            ->assertSee('Number of SMS Segments')
            ->assertSee('$19.000');
    }

    public function test_top_up_purchases_segments_and_calculates_the_amount(): void
    {
        SmsWallet::create([
            'balance_usd' => 0,
            'total_segments_sent' => 0,
            'cost_incurred_usd' => 0,
        ]);

        $response = $this->post('/top-up', [
            'segments' => 1000,
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success', 'Purchased 1,000 SMS segments for $19.000.');

        $wallet = SmsWallet::firstOrFail();

        $this->assertSame('19.00000', (string) $wallet->balance_usd);
    }

    public function test_top_up_requires_a_valid_segment_count(): void
    {
        $response = $this->post('/top-up', [
            'segments' => 0,
        ]);

        $response->assertSessionHasErrors('segments');

        $this->assertDatabaseCount('sms_wallets', 0);
    }
}
