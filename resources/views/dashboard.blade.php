<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fake Twilio Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-6xl mx-auto space-y-6">
        
        <h1 class="text-3xl font-bold mb-6 text-gray-800">Fake Twilio Console</h1>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- NEW SECTION: The 4 Numbers -->
        <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
            <div class="flex items-center space-x-2 mb-6">
                <span class="flex items-center justify-center w-6 h-6 bg-green-100 text-green-700 rounded-full text-xs font-bold">1</span>
                <h2 class="text-lg font-semibold text-gray-800">Available SMS Credit Reserve & Outbound Balance</h2>
            </div>

            <div class="grid grid-cols-2 gap-6">
                <!-- Card 1 & 2 -->
                <div class="border border-gray-200 rounded-lg p-5">
                    <div class="flex justify-between text-gray-500 text-sm mb-2">
                        <span>Prepaid SMS Credit Reserve</span>
                    </div>
                    <!-- Number 1 -->
                    <div class="text-3xl font-bold text-gray-900 mb-4">
                        ${{ number_format($wallet->balance_usd, 2) }} <span class="text-sm font-normal text-gray-400">USD</span>
                    </div>
                    <div class="flex justify-between text-sm border-t border-gray-100 pt-3">
                        <!-- Number 2 -->
                        <span class="text-green-600 flex items-center font-medium">
                            {{ number_format($remainingSegments) }} SMS segments
                        </span>
                        <span class="text-gray-400">~{{ $daysRunway }} days runway</span>
                    </div>
                </div>

                <!-- Card 3 & 4 -->
                <div class="border border-gray-200 rounded-lg p-5">
                    <div class="flex justify-between text-gray-500 text-sm mb-2">
                        <span>Outbound Volume (Cycle-to-Date)</span>
                    </div>
                    <!-- Number 3 -->
                    <div class="text-3xl font-bold text-gray-900 mb-4">
                        {{ number_format($wallet->total_segments_sent) }} <span class="text-sm font-normal text-gray-400">segs sent</span>
                    </div>
                    <!-- Number 4 -->
                    <div class="text-sm text-gray-600 border-t border-gray-100 pt-3">
                        <strong>${{ number_format($wallet->cost_incurred_usd, 2) }}</strong> cost incurred
                    </div>
                </div>
            </div>
        </div>

        <!-- NEW SECTION: Purchase SMS Segments -->
        <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Purchase SMS Segments</h2>
                <span class="text-sm text-gray-500">1 segment = ${{ number_format($costPerSegment, 3) }} USD</span>
            </div>

            @php($defaultSegments = old('segments', 1000))

            <form action="{{ route('topup') }}" method="POST" class="flex flex-wrap items-end gap-4 max-w-2xl">
                @csrf
                <div class="flex-1 min-w-[180px]">
                    <label for="segments" class="block text-sm font-semibold text-gray-700 mb-2">Number of SMS Segments</label>
                    <input
                        id="segments"
                        type="number"
                        name="segments"
                        value="{{ $defaultSegments }}"
                        min="1"
                        max="10000000"
                        step="1"
                        required
                        class="w-full border border-gray-300 rounded-md px-3 py-2"
                    >
                    @error('segments')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-[150px]">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Amount to Pay</label>
                    <div id="amount-preview" class="w-full border border-gray-200 bg-gray-50 rounded-md px-3 py-2 font-semibold text-gray-900">
                        ${{ number_format((int) $defaultSegments * $costPerSegment, 3) }}
                    </div>
                </div>

                <button type="submit" class="bg-green-700 hover:bg-green-800 text-white font-medium py-2 px-6 rounded-md">
                    Purchase
                </button>
            </form>
        </div>

        <!-- YOUR EXISTING MESSAGE TABLE -->
        <div class="bg-white shadow-md rounded-lg overflow-hidden mt-6">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800">Recent Outbound Messages</h2>
            </div>
            <table class="min-w-full leading-normal">
                <thead>
                    <tr class="bg-gray-200 text-gray-600 text-left text-sm uppercase font-semibold">
                        <th class="px-5 py-3">Message SID</th>
                        <th class="px-5 py-3">To</th>
                        <th class="px-5 py-3">From</th>
                        <th class="px-5 py-3">Body</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Price</th>
                        <th class="px-5 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    @forelse ($messages as $msg)
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="px-5 py-4 text-sm font-mono text-gray-500">{{ $msg->sid }}</td>
                            <td class="px-5 py-4 text-sm font-semibold">{{ $msg->to }}</td>
                            <td class="px-5 py-4 text-sm">{{ $msg->from ?? '—' }}</td>
                            <td class="px-5 py-4 text-sm">{{ $msg->body ?? '—' }}</td>
                            <td class="px-5 py-4 text-sm">
                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                    {{ $msg->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-right font-mono text-gray-700">
                                ${{ number_format($msg->displayPrice(), 3) }}
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-500">{{ $msg->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-gray-500">
                                No messages sent yet. Use your main project to send one!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const segmentInput = document.getElementById('segments');
        const amountPreview = document.getElementById('amount-preview');
        const costPerSegment = @json($costPerSegment);

        function updateAmountPreview() {
            const parsed = parseInt(segmentInput.value, 10);
            const segments = Number.isFinite(parsed) ? Math.max(0, parsed) : 0;
            const amount = segments * costPerSegment;

            amountPreview.textContent = '$' + amount.toLocaleString(undefined, {
                minimumFractionDigits: 3,
                maximumFractionDigits: 3,
            });
        }

        segmentInput.addEventListener('input', updateAmountPreview);
        updateAmountPreview();
    </script>
</body>
</html>