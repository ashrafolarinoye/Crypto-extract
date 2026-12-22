@extends('admin.layout')
@section('title', 'Website settings')
@section('eyebrow', 'Website')
@section('heading', 'Website settings')

@section('content')
<p class="mb-6 max-w-2xl text-sm leading-relaxed text-fog">Update your branding, homepage introduction and social links. To change featured stories, use the article editor. Leave a social link blank to hide its icon.</p>
<form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="settings-form space-y-6">
    @csrf @method('PUT')
    <section class="settings-panel"><h2>Branding</h2><p>Shown in the public navigation, footer and search metadata.</p>
        <div class="settings-grid">
            <label>Site name<input class="input" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" maxlength="80" required></label>
            <label>Brand tagline<input class="input" name="brand_tagline" value="{{ old('brand_tagline', $settings['brand_tagline']) }}" maxlength="80" required></label>
            <label class="settings-wide">Site description<textarea class="input" name="site_description" maxlength="300" rows="3" required>{{ old('site_description', $settings['site_description']) }}</textarea></label>
            <label class="settings-wide">Logo image <span>PNG, JPG or WebP, up to 2 MB. Uploading replaces the current logo.</span><input class="input" type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
            @if ($settings['logo_path'])<div class="settings-wide"><img class="settings-logo" src="{{ asset('storage/'.$settings['logo_path']) }}" alt="Current logo"><label class="settings-check"><input type="checkbox" name="remove_logo" value="1"> Restore the original logo</label></div>@endif
        </div>
    </section>
    <section class="settings-panel"><h2>Homepage introduction</h2><p>The text above the featured-story slider.</p>
        <div class="settings-grid">
            <label class="settings-wide">Eyebrow<input class="input" name="hero_eyebrow" value="{{ old('hero_eyebrow', $settings['hero_eyebrow']) }}" maxlength="120" required></label>
            <label>Headline, first line<input class="input" name="hero_title_first" value="{{ old('hero_title_first', $settings['hero_title_first']) }}" maxlength="80" required></label>
            <label>Headline, second line<input class="input" name="hero_title_second" value="{{ old('hero_title_second', $settings['hero_title_second']) }}" maxlength="80" required></label>
            <label class="settings-wide">Supporting text<input class="input" name="hero_description" value="{{ old('hero_description', $settings['hero_description']) }}" maxlength="180" required></label>
        </div>
    </section>
    <section class="settings-panel"><h2>Social links</h2><p>Use full URLs beginning with https:// or http://.</p>
        <div class="settings-grid">@foreach (['x' => 'X', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn'] as $network => $label)
            <label>{{ $label }}<input class="input" type="url" name="social_{{ $network }}" value="{{ old('social_'.$network, $settings['social_'.$network]) }}" maxlength="2048" placeholder="https://"></label>
        @endforeach</div>
    </section>
    <button class="btn-gold" type="submit">Save website settings</button>
</form>
@endsection
