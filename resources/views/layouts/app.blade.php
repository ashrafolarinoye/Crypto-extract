@php
    $siteName = $siteSettings['site_name'];
    $socialLinks = collect(config('social'))->mapWithKeys(fn ($url, $network) => [$network => $siteSettings['social_'.$network]])->filter();
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : $siteName.': African Crypto & Financial News';
    $desc = trim($__env->yieldContent('description')) ?: $siteSettings['site_description'];
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: 'https://images.unsplash.com/photo-1765475467677-579353b25ce0?auto=format&fit=crop&q=75&w=1200&h=630';
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    $nav = [
        ['Home', route('home'), 'home'], ['Latest', route('latest'), 'latest'], ['Africa', route('africa'), 'africa*'],
        ['Markets', route('markets'), 'markets'], ['Regulation', route('regulation'), 'regulation'],
        ['Stablecoins', route('stablecoins'), 'stablecoins'], ['DeFi', route('defi'), 'defi'],
        ['Insights', route('insights'), 'insights'], ['Learn', route('learn'), 'learn'],
    ];
@endphp
<!DOCTYPE html>
<html id="top" lang="en" class="bg-ink">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $desc }}">
    <link rel="canonical" href="{{ $canonical }}">
    @hasSection('noindex')<meta name="robots" content="noindex, follow">@else<meta name="robots" content="index, follow, max-image-preview:large">@endif
    <meta name="theme-color" content="#f7f7f4">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle ?: $siteName }}">
    <meta property="og:description" content="{{ $desc }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle ?: $siteName }}">
    <meta name="twitter:description" content="{{ $desc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    @yield('meta')
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }}" href="{{ route('rss') }}">
    <link rel="icon" href="{{ $siteSettings['logo_path'] ? asset('storage/'.$siteSettings['logo_path']) : asset('images/kryptoextract-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,700;0,800;1,500;1,700&display=swap" rel="stylesheet">
    <script>
        try { document.documentElement.dataset.theme = localStorage.getItem('kx-theme') === 'dark' ? 'dark' : 'light'; } catch (_) { document.documentElement.dataset.theme = 'light'; }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'NewsMediaOrganization', 'name' => $siteName, 'url' => url('/'),
        'description' => $siteSettings['site_description'],
        'sameAs' => $socialLinks->values()->all(),
        'publishingPrinciples' => route('editorial'), 'correctionsPolicy' => route('corrections'),
    ], JSON_UNESCAPED_SLASHES) !!}</script>
    @stack('jsonld')
</head>
<body class="public-site" x-data="{ menu: false, search: false }" :class="(menu || search) && 'overflow-hidden'" @keydown.escape.window="menu = false; search = false">
@yield('progress')
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[100] focus:bg-gold focus:px-4 focus:py-2 focus:text-ink">Skip to content</a>

{{-- Public masthead --}}
<header class="site-header">
    <div class="site-header-inner">
        <a href="{{ route('home') }}" class="site-brand" aria-label="{{ $siteName }} home">
            <span class="site-logo"><img @class(['custom-logo' => $siteSettings['logo_path']]) src="{{ $siteSettings['logo_path'] ? asset('storage/'.$siteSettings['logo_path']) : asset('images/kryptoextract-mark.png') }}" alt=""></span>
            <span class="site-brand-text">{{ $siteName }}<small>{{ $siteSettings['brand_tagline'] }}</small></span>
        </a>
        <nav class="desktop-nav" aria-label="Primary">
            @foreach ($nav as [$label, $href, $match])
                <a href="{{ $href }}" class="{{ request()->routeIs($match) ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="header-actions">
            <button type="button" class="theme-toggle" aria-label="Switch to dark mode" aria-pressed="false" title="Toggle light and dark mode">
                <svg class="theme-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></svg>
                <svg class="theme-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
            </button>
            <button @click="search = true; $nextTick(() => $refs.q.focus())" class="header-search" aria-label="Search"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
            <a href="{{ route('home') }}#newsletter" class="header-subscribe">Subscribe <span>↗</span></a>
            <button @click="menu = true" class="header-menu" aria-label="Open menu" aria-controls="mobile-navigation" :aria-expanded="menu.toString()"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18M3 12h18M3 17h12"/></svg></button>
        </div>
    </div>
</header>

{{-- Market ticker --}}
@include('partials.ticker', ['snapshot' => $tickerSnapshot ?? null])

{{-- Mobile menu --}}
<div id="mobile-navigation" x-cloak x-show="menu" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
    <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-black/70" @click="menu = false"></div>
    <div x-show="menu" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
         class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col overflow-y-auto border-r border-line bg-ink-2 p-6">
        <div class="flex items-center justify-between">
            <span class="font-display text-2xl font-extrabold">{{ $siteName }}</span>
            <button @click="menu = false" class="-mr-2 p-2" aria-label="Close menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
        </div>
        <ul class="mt-8 divide-y divide-line border-y border-line">
            @foreach ($nav as [$label, $href, $match])
                <li><a href="{{ $href }}" class="flex items-baseline justify-between py-4 font-display text-[26px] font-bold {{ request()->routeIs($match) ? 'text-gold' : 'text-paper' }}">{{ $label }}<span class="font-mono text-xs text-mute">→</span></a></li>
            @endforeach
        </ul>
        <div class="mt-8 grid grid-cols-2 gap-3 text-sm text-fog">
            <a href="{{ route('tip') }}" class="hover:text-gold">Submit a tip</a><a href="{{ route('advertise') }}" class="hover:text-gold">Advertise</a>
            <a href="{{ route('about') }}" class="hover:text-gold">About</a><a href="{{ route('contact') }}" class="hover:text-gold">Contact</a>
        </div>
        <a href="{{ route('home') }}#newsletter" @click="menu = false" class="btn-gold mt-8">The Daily Extract</a>
        <div class="mt-auto pt-8">@include('partials.social-links')</div>
    </div>
</div>

{{-- Search overlay --}}
<div x-cloak x-show="search" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 bg-ink/95 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Search">
    <div class="wrap pt-6 md:pt-16">
        <div class="flex justify-end"><button @click="search = false" class="meta p-2 hover:text-gold">Close ✕</button></div>
        <form action="{{ route('search') }}" method="get" class="mx-auto mt-10 max-w-3xl">
            <label for="q" class="kicker">Search KryptoExtract</label>
            <div class="mt-3 flex items-end border-b-2 border-gold">
                <input x-ref="q" id="q" name="q" type="search" autocomplete="off" placeholder="Stablecoins, Nigeria, ETF…" class="w-full bg-transparent py-3 font-display text-3xl text-paper placeholder:text-mute focus:outline-none md:text-5xl">
                <button class="pb-4 pl-4 text-gold" aria-label="Search"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
            </div>
            <div class="mt-8 flex flex-wrap gap-2">
                @foreach (['Nigeria', 'Stablecoins', 'Bitcoin ETF', 'Kenya', 'Regulation', 'DeFi'] as $t)
                    <a href="{{ route('search', ['q' => $t]) }}" class="border border-line-2 px-3 py-1.5 font-mono text-[11px] uppercase tracking-wider text-fog transition-colors hover:border-gold hover:text-gold">{{ $t }}</a>
                @endforeach
            </div>
        </form>
    </div>
</div>

@if (! request()->routeIs('home'))
    <div class="wrap pt-6"><x-ad placement="header_leaderboard" class="mx-auto max-w-[728px]" /></div>
@endif

<main id="main">
    @yield('content')
</main>

@include('partials.footer')
<a href="#top" class="back-to-top" aria-label="Back to top" title="Back to top"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></a>
</body>
</html>
