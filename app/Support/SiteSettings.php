<?php

namespace App\Support;

use App\Models\Setting;

class SiteSettings
{
    public static function defaults(): array
    {
        return [
            'site_name' => 'KryptoExtract',
            'site_description' => 'Clear-eyed reporting on crypto, money and the ideas reshaping finance, told with Africa at the heart of the story.',
            'brand_tagline' => "AFRICA'S CRYPTO NEWSROOM",
            'hero_eyebrow' => 'A CLEARER VIEW OF CRYPTO AND MONEY',
            'hero_title_first' => 'Follow the money.',
            'hero_title_second' => 'Find the meaning.',
            'hero_description' => 'A fresh perspective on digital assets, from Africa to the world.',
            'logo_path' => '',
        ] + collect(config('social'))->mapWithKeys(fn ($url, $network) => ['social_'.$network => $url])->all();
    }

    public static function all(): array
    {
        $defaults = self::defaults();
        $saved = Setting::whereIn('key', array_keys($defaults))->pluck('value', 'key')->all();

        return array_replace($defaults, $saved);
    }
}
