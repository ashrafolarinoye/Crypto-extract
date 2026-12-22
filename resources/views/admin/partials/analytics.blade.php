@php $range = $analytics['days']; @endphp
<section aria-label="Audience analytics" class="admin-analytics mb-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="kicker">Audience · last {{ $range }} days</h2>
        <nav aria-label="Date range" class="flex gap-px bg-line">
            @foreach (\App\Services\AnalyticsReport::RANGES as $r)
                <a href="{{ route('admin.dashboard', ['range' => $r]) }}" @if ($r === $range) aria-current="true" @endif
                   class="px-4 py-2 font-mono text-[11px] uppercase tracking-wider {{ $r === $range ? 'bg-gold text-ink' : 'bg-ink-2 text-fog hover:text-paper' }}">{{ $r }} days</a>
            @endforeach
        </nav>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-px bg-line md:grid-cols-4">
        @foreach ($analytics['totals'] as $t)
            <div class="bg-ink-2 p-5">
                <p class="meta">{{ $t['label'] }}</p>
                <p class="mt-3 font-display text-[34px] font-bold leading-none text-paper">{{ number_format($t['value']) }}</p>
                <p class="mt-2 font-mono text-[11px] {{ $t['change'] === null ? 'text-mute' : ($t['change'] >= 0 ? 'text-up' : 'text-down') }}">
                    @if ($t['change'] === null) No earlier data @else {{ $t['change'] >= 0 ? '▲ +' : '▼ ' }}{{ $t['change'] }}% vs previous {{ $range }} days @endif
                </p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        @foreach (['views' => 'Page views per day', 'visitors' => 'Visitors per day'] as $key => $title)
            @php $peak = $analytics['series']->max($key); @endphp
            <figure class="border border-line bg-card p-6">
                <figcaption class="flex items-baseline justify-between"><span class="kicker">{{ $title }}</span><span class="meta">Peak {{ number_format($peak) }}</span></figcaption>
                <div class="mt-6 flex h-40 items-end gap-[2px] border-b border-line-2">
                    @foreach ($analytics['series'] as $d)
                        <div class="group relative flex h-full flex-1 flex-col justify-end" tabindex="0" aria-label="{{ $d['label'] }}: {{ $d[$key] }}">
                            <div class="w-full rounded-t-[3px] bg-gold transition-colors group-hover:bg-paper group-focus:bg-paper" style="height: {{ $d[$key] ? max(2, $d[$key] / $peak * 100) : 0 }}%"></div>
                            <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap border border-line-2 bg-ink px-2 py-1 font-mono text-[11px] text-paper group-hover:block group-focus:block {{ $loop->index < $loop->count / 2 ? 'left-0' : 'right-0' }}">{{ $d['label'] }} · {{ number_format($d[$key]) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between font-mono text-[10px] text-mute"><span>{{ $analytics['series']->first()['label'] }}</span><span>{{ $analytics['series']->last()['label'] }}</span></div>
            </figure>
        @endforeach
    </div>

    <details class="mt-3">
        <summary class="meta cursor-pointer hover:text-gold">Daily figures as a table</summary>
        <div class="mt-3 max-h-72 overflow-auto border border-line bg-card">
            <table class="w-full text-left font-mono text-[12px] tabular-nums">
                <thead class="border-b border-line text-mute"><tr><th class="px-5 py-2">Day</th><th class="px-3 py-2 text-right">Page views</th><th class="px-5 py-2 text-right">Visitors</th></tr></thead>
                <tbody class="divide-y divide-line text-fog">
                    @foreach ($analytics['series']->reverse() as $d)
                        <tr><td class="px-5 py-2">{{ $d['label'] }}</td><td class="px-3 py-2 text-right">{{ number_format($d['views']) }}</td><td class="px-5 py-2 text-right">{{ number_format($d['visitors']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <div class="mt-6 overflow-x-auto border border-line bg-card">
        <h3 class="kicker border-b border-line px-6 py-4">Top articles</h3>
        <table class="w-full min-w-[640px] text-left text-[14px]">
            <thead class="border-b border-line font-mono text-[10px] uppercase tracking-wider text-mute"><tr><th class="px-6 py-3">Headline</th><th class="px-3 py-3 text-right">Views</th><th class="px-3 py-3 text-right">Reads</th><th class="px-3 py-3 text-right">Likes</th><th class="px-6 py-3 text-right">Shares</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($analytics['topArticles'] as $a)
                    <tr>
                        <td class="max-w-md px-6 py-3"><a href="{{ route('admin.articles.edit', $a) }}" class="hover:text-gold">{{ \Illuminate\Support\Str::limit($a->title, 70) }}</a></td>
                        @foreach (['views_count', 'reads_count', 'likes_count', 'shares_count'] as $col)
                            <td class="px-3 py-3 text-right font-mono text-[12px] tabular-nums text-fog last:px-6">{{ number_format($a->{$col}) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-fog">No article activity in this period yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 grid gap-6 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Top pages', $analytics['topPages'], 'No page views yet.'],
            ['Traffic from other sites', $analytics['referrers'], 'No outside referrals yet.'],
            ['Devices', $analytics['devices'], 'No page views yet.'],
            ['Shares by channel', $analytics['channels'], 'No shares yet.'],
        ] as [$title, $rows, $empty])
            <section class="min-w-0 border border-line bg-card p-5">
                <h3 class="kicker">{{ $title }}</h3>
                <ul class="mt-4 space-y-3">
                    @forelse ($rows as $label => $n)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-[13px]"><span class="truncate text-fog" title="{{ $label }}">{{ $label }}</span><span class="font-mono tabular-nums text-paper">{{ number_format($n) }}</span></div>
                            <div class="mt-1 h-1 bg-line"><div class="h-1 rounded-r-full bg-gold" style="width: {{ $n / max(1, $rows->max()) * 100 }}%"></div></div>
                        </li>
                    @empty
                        <li class="text-[13px] text-mute">{{ $empty }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>

    <p class="mt-3 text-[12px] text-mute">Bots and signed-in staff are excluded. No cookies are used for visit counting; a visitor is counted once per day. Days follow {{ config('app.newsroom_timezone') }} time.</p>
</section>
