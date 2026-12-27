@php
    $s = $snapshot ?? null;
    $order = array_flip(['USDT', 'USD', 'USDC', 'BTC', 'ETH', 'BNB', 'SOL']);
    $pairs = collect($s['naira_pairs'] ?? [])->sortBy(fn ($a) => $order[$a['symbol']] ?? PHP_INT_MAX)->values();
@endphp
<section aria-label="Market summary" class="border border-line bg-card">
    <header class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <h3 class="kicker">Market summary</h3>
        @if ($pairs->isNotEmpty())<span class="font-mono text-[10px] uppercase tracking-wider text-mute">{{ $s['naira_stale'] ? 'Delayed' : 'Live' }}</span>@endif
    </header>
    @if ($pairs->isNotEmpty())
        <ul class="divide-y divide-line">
            @foreach ($pairs as $a)
                @php $change = $a['change']; @endphp
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <span class="font-mono text-[12px] font-medium tracking-wider text-paper">{{ $a['symbol'] }} / NGN</span>
                    <div class="text-right">
                        <p class="font-mono text-[14px] text-paper">₦{{ number_format($a['price'], 2) }}</p>
                        <p class="font-mono text-[11px] {{ $change === null || (float) $change === 0.0 ? 'text-mute' : ($change > 0 ? 'text-up' : 'text-down') }}">{{ $change === null ? '—' : ($change > 0 ? '+' : '').number_format($change, 2).'%' }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        <footer class="border-t border-line px-5 py-3 font-mono text-[10px] uppercase tracking-wider text-mute">
            Updated {{ \Carbon\Carbon::createFromTimestamp($s['naira_updated_at'])->utc()->format('H:i') }} UTC / 24h change / Data: Monierate
        </footer>
    @else
        <div class="px-5 py-10 text-center">
            <p class="font-display text-lg text-paper">Naira rates unavailable</p>
            <p class="mt-1 text-[13px] text-mute">Monierate rates are unavailable right now. Please check back shortly.</p>
        </div>
    @endif
</section>
