<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_branding_homepage_and_social_links(): void
    {
        $this->withoutVite();
        Http::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $settings = SiteSettings::defaults();
        unset($settings['logo_path']);
        $settings['site_name'] = 'Newsroom Test';
        $settings['hero_title_first'] = 'Fresh perspectives';
        $settings['social_instagram'] = '';

        $this->actingAs($admin)->put(route('admin.settings.update'), $settings)
            ->assertRedirect(route('admin.settings.edit'))->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Newsroom Test')->assertSee('Fresh perspectives')
            ->assertDontSee('social-instagram', false);
    }

    public function test_only_admins_can_edit_settings_and_social_urls_must_be_http(): void
    {
        $this->withoutVite();
        $settings = SiteSettings::defaults();
        unset($settings['logo_path']);
        $settings['social_x'] = 'javascript:alert(1)';
        $this->put(route('admin.settings.update'), $settings)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->put(route('admin.settings.update'), $settings)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.settings.update'), $settings)->assertSessionHasErrors('social_x');
    }
}
