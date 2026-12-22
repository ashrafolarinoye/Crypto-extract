@extends('pages.shell')
@section('page_eyebrow', 'About')
@section('page_title', 'About KryptoExtract')
@section('page_intro', 'An independent publication covering cryptocurrency, blockchain and digital finance, written from Africa for a global audience.')
@section('page_body')
<p>Money is changing, but the conversation about it too often starts somewhere else. KryptoExtract brings the lens closer to home, exploring how technology, policy and everyday decisions intersect across Africa’s financial landscape.</p>
<p>We look beyond the flash of a price chart to ask better questions: who is building, who has access, what is changing, and what might be at stake? Our aim is useful context without the noise.</p>
<h2>Where our curiosity leads</h2>
<ul>
    <li><strong>Africa</strong>: the local stories and cross-border connections shaping digital finance.</li>
    <li><strong>Markets</strong>: the movements, institutions and ideas behind the numbers.</li>
    <li><strong>Regulation</strong>: the choices policymakers make and what those choices mean.</li>
    <li><strong>Stablecoins &amp; DeFi</strong>: emerging financial tools, their uses and their risks.</li>
    <li><strong>Insights</strong>: space for deeper analysis and considered points of view.</li>
</ul>
<h2>How we are funded</h2>
<p>We are supported by direct advertising and clearly labelled sponsored content. Advertisers have no influence over our reporting. Read more on our <a href="{{ route('transparency') }}">transparency page</a> and <a href="{{ route('editorial') }}">editorial policy</a>.</p>
<h2>Get in touch</h2>
<p>Tips, corrections and story ideas are welcome. Use our <a href="{{ route('tip') }}">tip form</a> or <a href="{{ route('contact') }}">contact the newsroom</a>.</p>
@if (\App\Models\Article::live()->where('is_demo', true)->exists())<p class="note">Some articles on this site are demonstration content, not real reporting. They are labelled on the article page.</p>@endif
@endsection
