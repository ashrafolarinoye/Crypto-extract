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
            ->assertSee('Pause automatic rotation')
            ->assertSee('<title>Crypto, Blockchain and Digital finance news | KryptoExtract</title>', false)
            ->assertSee('Crypto Newsroom')
            ->assertDontSee('THE BIG STORY')
            ->assertDontSee('IN THE SPOTLIGHT');

        foreach (config('social') as $url) {
            $response->assertSee($url);
        }
    }

    public function test_featured_carousel_uses_each_articles_image(): void
    {
        $this->withoutVite();
        Http::fake();
        for ($i = 1; $i <= 3; $i++) {
            Article::create([
                'title' => 'Story with image '.$i,
                'slug' => 'story-with-image-'.$i,
                'status' => 'published',
                'published_at' => now()->subMinutes($i),
                'is_featured' => $i === 1,
                'image' => 'https://example.test/story-'.$i.'.jpg',
                'image_alt' => 'Image for story '.$i,
            ]);
        }

        $response = $this->get('/')->assertOk();
        for ($i = 1; $i <= 3; $i++) {
            $response->assertSee(
                'class="feature-art feature-story-image" aria-label="Read Story with image '.$i.'"><img src="https://example.test/story-'.$i.'.jpg" alt="Image for story '.$i.'">',
                false
            );
        }
        $response->assertDontSee('images/editorial-orb.png', false);
    }
}
