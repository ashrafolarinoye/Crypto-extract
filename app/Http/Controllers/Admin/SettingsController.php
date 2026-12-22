<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['settings' => SiteSettings::all()]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:80'],
            'site_description' => ['required', 'string', 'max:300'],
            'brand_tagline' => ['required', 'string', 'max:80'],
            'hero_eyebrow' => ['required', 'string', 'max:120'],
            'hero_title_first' => ['required', 'string', 'max:80'],
            'hero_title_second' => ['required', 'string', 'max:80'],
            'hero_description' => ['required', 'string', 'max:180'],
            'social_x' => ['nullable', 'url:http,https', 'max:2048'],
            'social_instagram' => ['nullable', 'url:http,https', 'max:2048'],
            'social_facebook' => ['nullable', 'url:http,https', 'max:2048'],
            'social_linkedin' => ['nullable', 'url:http,https', 'max:2048'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $logo = $request->hasFile('logo') ? $request->file('logo')->store('branding', 'public') : null;
        DB::transaction(function () use ($validated, $logo) {
            foreach (array_keys(SiteSettings::defaults()) as $key) {
                if ($key === 'logo_path') {
                    continue;
                }
                Setting::put($key, $validated[$key] ?? '');
            }
            if ($logo !== null) {
                Setting::put('logo_path', $logo);
            } elseif (! empty($validated['remove_logo'])) {
                Setting::put('logo_path', '');
            }
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Website settings updated.');
    }
}
