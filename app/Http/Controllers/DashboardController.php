<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use App\Models\SmsWallet;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $messages = SmsMessage::latest()->get();

        // Get Wallet Data
        $wallet = SmsWallet::firstOrCreate([]);

        $costPerSegment = (float) config('twilio.cost_per_segment', 0.019);

        // Calculate Segments Remaining (Number 2)
        $remainingSegments = $costPerSegment > 0
            ? (int) floor((float) $wallet->balance_usd / $costPerSegment)
            : 0;

        // Calculate Days Runway (Assuming 170 messages/day)
        $daysRunway = $remainingSegments > 0 ? (int) floor($remainingSegments / 170) : 0;

        return view('dashboard', compact(
            'messages',
            'wallet',
            'remainingSegments',
            'daysRunway',
            'costPerSegment'
        ));
    }

    public function topUp(Request $request)
    {
        $validated = $request->validate([
            'segments' => ['required', 'integer', 'min:1', 'max:10000000'],
        ]);

        $segments = (int) $validated['segments'];
        $costPerSegment = (float) config('twilio.cost_per_segment', 0.019);
        $amount = round($segments * $costPerSegment, 5);

        $wallet = SmsWallet::firstOrCreate([]);
        $wallet->increment('balance_usd', $amount);

        return back()->with(
            'success',
            sprintf(
                'Purchased %s SMS segments for $%s.',
                number_format($segments),
                number_format($amount, 3)
            )
        );
    }
}
