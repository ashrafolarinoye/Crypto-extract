<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomePresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_social_links_and_featured_story_controls(): void
    {
        $this->withoutVite();
        Http::fake();
        for ($i = 1; $i <= 3; $i++) {
            Article::create([
                'title' => 'Test story '.$i, 'slug' => 'test-story-'.$i,
                'status' => 'published', 'published_at' => now()->subMinutes($i),
                'is_featured' => $i === 1,
            ]);
        }

        $response = $this->get('/')->assertOk()
            ->assertSee('heroSlider(3)', false)
            ->assertSee('Show story 3: Test story 3')
            ->assertSee('Pause automatic rotation');

        foreach (config('social') as $url) {
            $response->assertSee($url);
        }
    }
}
