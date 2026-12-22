@extends('layouts.app')

@section('title', 'African Crypto, Blockchain & Digital Finance News')
@section('description', $siteSettings['site_description'])

@section('content')
{{-- The front page: an editorial lead and a curated news rail. --}}
<section class="front-wrap" aria-label="Top stories">
    <div class="front-grid">
        <div class="front-main">
            <div class="front-topline"><span>THE CRYPTO BRIEF</span><span>{{ now()->format('l, F j, Y') }}</span></div>
            <div class="front-intro"><div><p>{{ $siteSettings['hero_eyebrow'] }}</p><h1>{{ $siteSettings['hero_title_first'] }}<br><em>{{ $siteSettings['hero_title_second'] }}</em></h1></div><span>{{ $siteSettings['hero_description'] }} <b>↘</b></span></div>
            @php $heroStories = $featured ? collect([$featured])->concat($secondary)->take(3)->values() : collect(); @endphp
            @if ($heroStories->isNotEmpty())
                <div x-data="heroSlider({{ $heroStories->count() }})" @mouseenter="hovering = true" @mouseleave="hovering = false" @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)" class="hero-slider" role="region" aria-label="Featured stories" aria-roledescription="carousel">
                    <div :aria-live="playing && !hovering && !focused ? 'off' : 'polite'">
                        @foreach ($heroStories as $i => $story)
                            <article class="feature-story" x-show="slide === {{ $i }}" @if ($i > 0) x-cloak @endif role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $heroStories->count() }}">
                                <div class="feature-copy">
                                    <div class="feature-label">{{ $i === 0 ? 'THE BIG STORY' : 'IN THE SPOTLIGHT' }}</div>
                                    <div class="feature-meta">{{ $story->category->name ?? 'News' }} <span>/</span> {{ $story->published_at?->diffForHumans() }}</div>
                                    <h2><a href="{{ $story->url }}">{{ $story->title }}</a></h2>
                                    @if ($story->is_sponsored)<span class="badge-sponsored">Sponsored</span>@elseif ($story->is_press_release)<span class="badge-press">Press release</span>@endif
                                    <p>{{ $story->excerpt }}</p>
                                    <a href="{{ $story->url }}" class="read-feature">Read the story <span>↗</span></a>
                                </div>
                                <a href="{{ $story->url }}" class="feature-art {{ $i > 0 ? 'feature-story-image' : '' }}" aria-label="Read {{ $story->title }}"><img src="{{ $i === 0 ? asset('images/editorial-orb.png') : $story->img(1000, 800) }}" alt="{{ $i === 0 ? '' : $story->image_alt }}"></a>
                                <span class="feature-number">0{{ $i + 1 }} / THE EXTRACT</span>
                            </article>
                        @endforeach
                    </div>
                    @if ($heroStories->count() > 1)
                        <div class="slider-controls" x-cloak>
                            <span>FEATURED STORIES</span>
                            <div class="slider-navigation">
                                <div class="slider-dots" role="group" aria-label="Choose featured story">
                                    @foreach ($heroStories as $i => $story)<button type="button" class="slider-dot" @click="select({{ $i }})" :aria-current="slide === {{ $i }} ? 'true' : 'false'" aria-label="Show story {{ $i + 1 }}: {{ $story->title }}"></button>@endforeach
                                </div>
                                <button type="button" @click="playing = !playing" x-show="!motionQuery || !motionQuery.matches" :aria-label="playing ? 'Pause automatic rotation' : 'Resume automatic rotation'" :title="playing ? 'Pause automatic rotation' : 'Resume automatic rotation'" x-text="playing ? 'Ⅱ' : '▶'"></button>
                                <button type="button" @click="previous()" aria-label="Previous story">←</button><button type="button" @click="next()" aria-label="Next story">→</button>
                            </div>
                        </div>
                        <div class="front-picks slider-picks" x-cloak>
                            @foreach ($heroStories as $i => $story)
                                <button type="button" class="front-pick" @click="select({{ $i }})" :aria-current="slide === {{ $i }} ? 'true' : 'false'" :class="{ 'is-active': slide === {{ $i }} }">
                                    <span class="pick-number">0{{ $i + 1 }} <i></i></span><span class="pick-meta">{{ $story->is_sponsored ? 'Sponsored' : ($story->is_press_release ? 'Press release' : ($story->category->name ?? 'News')) }} / {{ $story->published_at?->diffForHumans(short: true) }}</span><strong>{{ $story->title }}</strong>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="front-empty"><h2>A fresh perspective is on its way.</h2><p>The newsroom is preparing its next stories. Come back for a closer look.</p></div>
            @endif
        </div>
        <aside class="front-sidebar" aria-label="Latest headlines">
            <form action="{{ route('search') }}" method="get" class="front-search-form">
                <div class="front-search"><label class="sr-only" for="front-search">Search articles</label><input id="front-search" name="q" type="search" placeholder="Search articles, topics..."><button type="submit" aria-label="Search"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button></div>
                <div class="front-search-filter"><label for="front-category">FILTER BY</label><select id="front-category" name="category"><option value="">All categories</option>@foreach ($categories as $filterCategory)<option value="{{ $filterCategory->slug }}">{{ $filterCategory->name }}</option>@endforeach</select></div>
            </form>
            <div class="rail-heading"><div><span>THE LATEST</span><h2>On our radar</h2></div><a href="{{ route('latest') }}">View all ↗</a></div>
            @if ($secondary->first())
                @php $railLead = $secondary->first(); @endphp
                <a class="rail-lead" href="{{ $railLead->url }}"><img src="{{ $railLead->img(700, 500) }}" alt="{{ $railLead->image_alt }}"><span class="rail-overlay"></span><span class="rail-lead-copy"><small>{{ $railLead->is_sponsored ? 'Sponsored' : ($railLead->is_press_release ? 'Press release' : ($railLead->category->name ?? 'News')) }} &nbsp; / &nbsp; {{ $railLead->published_at?->diffForHumans(short: true) }}</small><strong>{{ $railLead->title }}</strong><b>READ STORY ↗</b></span></a>
            @endif
            <div class="rail-list">
                @forelse ($secondary->skip(1)->concat($latest)->take(4) as $story)
                    <a class="rail-story" href="{{ $story->url }}"><span><small>{{ $story->is_sponsored ? 'Sponsored' : ($story->is_press_release ? 'Press release' : ($story->category->name ?? 'News')) }} <i>/</i> {{ $story->published_at?->diffForHumans(short: true) }}</small><strong>{{ $story->title }}</strong></span><img src="{{ $story->img(180, 180) }}" alt="" loading="lazy"></a>
                @empty
                    <p class="rail-empty">The next stories from our newsroom will appear here.</p>
                @endforelse
            </div>
            <a href="{{ route('latest') }}" class="rail-more">EXPLORE ALL STORIES <span>↗</span></a>
        </aside>
    </div>
</section>
<div class="wrap pb-12"><x-ad placement="homepage_banner" class="mx-auto max-w-[970px]" /></div>

{{-- ═══ Latest + sidebar ═══ --}}
<section class="wrap pb-16 md:pb-24">
    <div class="grid gap-12 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-8">
            <header class="flex items-end justify-between border-b border-line pb-4">
                <div><p class="kicker">Newsroom</p><h2 class="hed mt-1 text-[32px] md:text-[40px]">Latest news</h2></div>
                <a href="{{ route('latest') }}" class="btn-line !px-4 !py-2.5">Full archive →</a>
            </header>
            <div class="divide-y divide-line">
                @foreach ($latest as $a)
                    <div class="py-7">@include('partials.story', ['article' => $a, 'variant' => 'row'])</div>
                @endforeach
            </div>
        </div>

        <aside class="space-y-10 lg:col-span-4">
            <div class="lg:sticky lg:top-6 space-y-10">
                <x-ad placement="homepage_sidebar" class="mx-auto w-full max-w-[300px]" />
                <section>
                    <h3 class="kicker border-t-2 border-gold pt-3">More stories</h3>
                    <ol class="mt-5 space-y-6">
                        @foreach ($secondary->concat($latest)->take(5) as $i => $m)
                            <li>@include('partials.story', ['article' => $m, 'variant' => 'text', 'n' => $i + 1])</li>
                        @endforeach
                    </ol>
                </section>
            </div>
        </aside>
    </div>
</section>

{{-- Research videos are discovered from storage/app/public/videos. --}}
<section class="video-section" id="videos" aria-labelledby="video-heading">
    <div class="wrap">
        <div class="video-heading">
            <div><p class="kicker">WATCH &amp; LEARN</p><h2 id="video-heading">The research room</h2><p>Go beyond the headline with research, explainers and conversations worth your time.</p></div>
            <span class="video-heading-label">KX / VIDEO JOURNAL</span>
        </div>
        @if (count($researchVideos))
            <div class="video-grid">
                @foreach ($researchVideos as $video)
                    <article class="video-card">
                        <video controls preload="metadata" playsinline aria-label="{{ $video['title'] }}">
                            <source src="{{ $video['url'] }}" type="{{ $video['type'] }}">
                            Your browser does not support embedded video.
                        </video>
                        <div class="video-card-copy"><span>RESEARCH / VIDEO</span><h3>{{ $video['title'] }}</h3></div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="video-empty"><span class="video-play" aria-hidden="true">▶</span><div><h3>A closer look, in motion</h3><p>Our video desk is getting ready. Soon you’ll find thoughtful takes on the ideas moving digital finance.</p></div></div>
        @endif
    </div>
</section>

{{-- ═══ Africa in focus ═══ --}}
<section class="relative overflow-hidden border-y border-line bg-ink-2 py-16 md:py-24" aria-labelledby="africa-h">
    <div aria-hidden="true" class="pointer-events-none absolute -right-6 -top-10 select-none font-display text-[260px] font-extrabold leading-none text-white/[0.025] md:text-[420px]">AF</div>
    <div class="wrap relative">
        <header class="grid gap-6 md:grid-cols-12 md:items-end">
            <div class="md:col-span-7">
                <p class="kicker">THE CONTINENT / IN CONTEXT</p>
                <h2 id="africa-h" class="hed mt-2 text-[48px] md:text-[84px]">Africa <em class="font-medium text-gold">in focus</em></h2>
            </div>
            <p class="max-w-md text-[16px] leading-relaxed text-fog md:col-span-5 md:justify-self-end">From cross-border payments to local policy, follow the people and decisions shaping Africa’s digital economy.</p>
        </header>

        <nav class="no-scrollbar mt-8 flex gap-2 overflow-x-auto" aria-label="Countries">
            @foreach (['Nigeria', 'Ghana', 'Kenya', 'South Africa', 'Rwanda', 'Ethiopia'] as $c)
                <a href="{{ route('country', \Illuminate\Support\Str::slug($c)) }}" class="shrink-0 border border-line-2 px-4 py-2 font-mono text-[11px] uppercase tracking-wider text-fog transition-colors hover:border-gold hover:text-gold">{{ $c }} @isset($countries[$c])<span class="ml-1 text-mute">{{ $countries[$c] }}</span>@endisset</a>
            @endforeach
            <a href="{{ route('africa') }}" class="shrink-0 bg-gold px-4 py-2 font-mono text-[11px] uppercase tracking-wider text-ink transition-colors hover:bg-paper">All Africa →</a>
        </nav>

        @php $lead = $africa->first(); $rest = $africa->slice(1)->values(); @endphp
        <div class="mt-12 grid gap-px bg-line lg:grid-cols-12">
            @if ($lead)
                <article class="group relative min-h-[420px] overflow-hidden bg-ink lg:col-span-7 lg:min-h-[560px]">
                    <a href="{{ $lead->url }}" class="absolute inset-0"><img src="{{ $lead->img(1400, 1000) }}" alt="{{ $lead->image_alt }}" loading="lazy" class="size-full object-cover transition-transform duration-1000 group-hover:scale-[1.04]"></a>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink via-ink/60 to-transparent"></div>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 p-6 md:p-10">
                        <span class="inline-block bg-gold px-2.5 py-1 font-mono text-[11px] font-medium uppercase tracking-[0.16em] text-ink">{{ $lead->country ?? 'Africa' }}</span>
                        <h3 class="hed mt-4 text-[30px] md:text-[44px]"><a href="{{ $lead->url }}" class="pointer-events-auto link-hed">{{ $lead->title }}</a></h3>
                        <p class="mt-3 hidden max-w-xl text-[16px] text-paper/80 md:block">{{ $lead->excerpt }}</p>
                        <p class="meta mt-4 !text-paper/60">{{ $lead->author->name ?? '' }} / {{ $lead->published_at?->format('j M Y') }}</p>
                    </div>
                </article>
            @endif
            <div class="grid gap-px bg-line sm:grid-cols-2 lg:col-span-5">
                @foreach ($rest as $a)
                    <article class="group flex flex-col justify-between bg-ink-2 p-6 transition-colors hover:bg-card">
                        <div>
                            <p class="font-display text-[26px] font-bold italic leading-none text-gold">{{ $a->country ?? 'Africa' }}</p>
                            <h3 class="hed mt-4 text-[20px]"><a href="{{ $a->url }}" class="link-hed">{{ $a->title }}</a></h3>
                        </div>
                        <p class="meta mt-6">{{ $a->published_at?->format('j M Y') }} / {{ $a->reading_time }} min</p>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

<div class="wrap py-12"><x-ad placement="between_content" class="mx-auto max-w-[970px]" /></div>

{{-- ═══ Market intelligence ═══ --}}
<section class="wrap pb-16 md:pb-24" aria-labelledby="mi-h">
    <header class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-4">
        <div><p class="kicker">Market intelligence</p><h2 id="mi-h" class="hed mt-1 text-[32px] md:text-[44px]">Beyond the price chart</h2></div>
        <a href="{{ route('markets') }}" class="btn-line !px-4 !py-2.5">Markets desk →</a>
    </header>
    <div class="mt-10 grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-5">
            @if ($markets->first()) @include('partials.story', ['article' => $markets->first(), 'variant' => 'card', 'ratio' => 'aspect-[4/3]', 'size' => 'text-[30px]', 'w' => 1000]) @endif
        </div>
        <div class="space-y-6 lg:col-span-4 lg:border-x lg:border-line lg:px-8">
            @foreach ($markets->slice(1) as $a)
                <div class="border-b border-line pb-6 last:border-0 last:pb-0">@include('partials.story', ['article' => $a, 'variant' => 'text', 'size' => 'text-[22px]'])</div>
            @endforeach
        </div>
        <div class="lg:col-span-3">@include('partials.market-panel', ['snapshot' => $snapshot])</div>
    </div>
</section>

{{-- ═══ Regulation & policy ═══ --}}
<section class="border-y border-line bg-card py-16 md:py-24" aria-labelledby="reg-h">
    <div class="wrap grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <p class="kicker">Regulation &amp; policy</p>
            <h2 id="reg-h" class="hed mt-2 text-[40px] md:text-[56px]">The rules<br>behind the rails</h2>
            <p class="mt-5 max-w-sm text-[16px] leading-relaxed text-fog">Policy can change how an entire market moves. We follow the decisions, debates and trade-offs behind the rules.</p>
            <a href="{{ route('regulation') }}" class="btn-gold mt-8">Regulation desk →</a>
        </div>
        <ol class="lg:col-span-8">
            @foreach ($regulation as $i => $a)
                <li class="group grid grid-cols-[48px_1fr] gap-4 border-t border-line-2 py-6 first:border-gold md:grid-cols-[72px_1fr_180px] md:gap-8">
                    <span class="font-mono text-sm text-gold">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <p class="kicker-muted">{{ $a->country ?? 'Pan-African' }}</p>
                        <h3 class="hed mt-1.5 text-[22px] md:text-[28px]"><a href="{{ $a->url }}" class="link-hed">{{ $a->title }}</a></h3>
                        <p class="mt-2 line-clamp-2 text-[15px] text-fog">{{ $a->excerpt }}</p>
                    </div>
                    <a href="{{ $a->url }}" class="zoom col-span-2 hidden aspect-[4/3] self-start md:col-span-1 md:block"><img src="{{ $a->img(400, 300) }}" alt="{{ $a->image_alt }}" loading="lazy"></a>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ═══ Insights & analysis ═══ --}}
<section class="wrap py-16 md:py-24" aria-labelledby="in-h">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="kicker">Insights &amp; analysis</p><h2 id="in-h" class="hed mt-1 text-[40px] md:text-[64px]">Voices <em class="font-medium text-gold">&amp; views</em></h2></div>
        <a href="{{ route('insights') }}" class="btn-line !px-4 !py-2.5">All insights →</a>
    </header>
    <div class="mt-10 grid gap-px border-y border-line bg-line md:grid-cols-3">
        @foreach ($insights as $a)
            <article class="group flex flex-col bg-ink p-7 md:p-9">
                <span class="font-display text-[80px] font-extrabold leading-[0.6] text-gold/60">“</span>
                <h3 class="hed mt-2 flex-1 text-[24px] md:text-[28px]"><a href="{{ $a->url }}" class="link-hed">{{ $a->title }}</a></h3>
                <p class="mt-4 line-clamp-3 text-[15px] leading-relaxed text-fog">{{ $a->excerpt }}</p>
                <div class="mt-7 flex items-center gap-3 border-t border-line pt-5">
                    <img src="{{ $a->author->photo_url }}" alt="" class="size-11 rounded-full object-cover grayscale" loading="lazy" width="44" height="44">
                    <div><p class="text-[14px] font-medium text-paper">{{ $a->author->name }}</p><p class="meta">{{ $a->author->role }}</p></div>
                </div>
            </article>
        @endforeach
    </div>

    @if ($stable->count())
        <div class="mt-16">
            <div class="flex items-baseline justify-between border-t-2 border-gold pt-3"><h3 class="kicker">Stablecoins</h3><a href="{{ route('stablecoins') }}" class="meta transition-colors hover:text-gold">Section →</a></div>
            <div class="mt-6 grid gap-8 md:grid-cols-3">
                @foreach ($stable as $a) @include('partials.story', ['article' => $a, 'variant' => 'card', 'ratio' => 'aspect-[16/10]', 'size' => 'text-[21px]', 'noExcerpt' => true]) @endforeach
            </div>
        </div>
    @endif
</section>

@include('partials.newsletter', ['source' => 'home'])
@endsection
