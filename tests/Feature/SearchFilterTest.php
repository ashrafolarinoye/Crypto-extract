<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_can_filter_by_category_and_query(): void
    {
        $this->withoutVite();
        Http::fake();
        $markets = Category::create(['name' => 'Markets', 'slug' => 'markets']);
        $africa = Category::create(['name' => 'Africa', 'slug' => 'africa']);
        foreach ([[$markets, 'Bitcoin markets'], [$africa, 'Bitcoin in Africa']] as [$category, $title]) {
            Article::create(['title' => $title, 'slug' => str($title)->slug(), 'category_id' => $category->id, 'status' => 'published', 'published_at' => now()]);
        }

        $this->get('/search?q=Bitcoin&category=markets')->assertOk()
            ->assertSee('Bitcoin markets')->assertDontSee('Bitcoin in Africa');
        $this->get('/search?category=africa')->assertOk()
            ->assertSee('Bitcoin in Africa')->assertDontSee('Bitcoin markets');
        $this->get('/search?q=Bitcoin&category=unknown')->assertOk()
            ->assertDontSee('Bitcoin markets')->assertDontSee('Bitcoin in Africa');
    }
}
