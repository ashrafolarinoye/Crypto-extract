<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ArticleSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.newsroom_timezone' => 'Africa/Lagos']);
        Carbon::setTestNow('2026-12-01 08:00:00'); // 09:00 in Lagos

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    public function test_scheduled_time_is_read_in_the_newsroom_timezone(): void
    {
        $this->actingAs($this->admin)->post(route('admin.articles.store'), $this->form([
            'status' => 'scheduled', 'published_at' => '2026-12-01T10:30',
        ]))->assertSessionHasNoErrors();

        $article = Article::sole();
        $this->assertSame('scheduled', $article->status);
        $this->assertSame('2026-12-01 09:30:00', $article->published_at->toDateTimeString());
        $this->actingAs($this->admin)->get(route('admin.articles.edit', $article))->assertSee('2026-12-01T10:30');
    }

    public function test_scheduling_requires_a_future_time(): void
    {
        $this->actingAs($this->admin)->post(route('admin.articles.store'), $this->form(['status' => 'scheduled']))
            ->assertSessionHasErrors('published_at');

        $this->actingAs($this->admin)->post(route('admin.articles.store'), $this->form([
            'status' => 'scheduled', 'published_at' => '2026-12-01T08:00',
        ]))->assertSessionHasErrors('published_at');

        $this->assertSame(0, Article::count());
    }

    public function test_publishing_with_a_future_date_schedules_the_article(): void
    {
        $this->actingAs($this->admin)->post(route('admin.articles.store'), $this->form([
            'status' => 'published', 'published_at' => '2026-12-02T09:00',
        ]));

        $this->assertSame('scheduled', Article::sole()->status);
    }

    public function test_a_scheduled_article_is_hidden_until_its_time_and_then_published(): void
    {
        $article = $this->article(['status' => 'scheduled', 'published_at' => now()->addHour()]);

        auth()->logout();
        $this->get(route('article.show', $article))->assertNotFound();
        $this->artisan('articles:publish-scheduled')->assertSuccessful();
        $this->assertSame('scheduled', $article->fresh()->status);

        $this->travel(61)->minutes();
        $this->get(route('article.show', $article))->assertOk();
        $this->artisan('articles:publish-scheduled')->assertSuccessful();

        $fresh = $article->fresh();
        $this->assertSame('published', $fresh->status);
        $this->assertTrue($fresh->updated_at->equalTo($article->updated_at));
    }

    public function test_a_queued_featured_story_takes_the_hero_slot_only_when_it_goes_live(): void
    {
        $current = $this->article(['is_featured' => true, 'published_at' => now()->subDay()]);

        $this->actingAs($this->admin)->post(route('admin.articles.store'), $this->form([
            'title' => 'Next lead', 'status' => 'scheduled', 'published_at' => '2026-12-01T12:00', 'is_featured' => '1',
        ]));

        $this->assertTrue($current->fresh()->is_featured);

        $this->travel(4)->hours();
        $this->artisan('articles:publish-scheduled')->assertSuccessful();

        $this->assertFalse($current->fresh()->is_featured);
        $this->assertTrue(Article::where('title', 'Next lead')->sole()->is_featured);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + ['title' => 'A story', 'kind' => 'news', 'status' => 'draft'];
    }

    private function article(array $attributes = []): Article
    {
        return Article::create($attributes + [
            'title' => 'Story '.uniqid(), 'slug' => 'story-'.uniqid(), 'body' => '<p>Body</p>',
            'status' => 'published', 'published_at' => now(),
        ]);
    }
}
