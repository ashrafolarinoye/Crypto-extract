<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AnalyticsEvent;
use App\Models\Article;
use App\Models\ArticleLike;
use App\Models\User;
use App\Services\AnalyticsReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148 Safari/604.1';

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::fake(['*' => Http::response([], 500)]);
        $this->article = Article::create([
            'title' => 'Measured story', 'slug' => 'measured-story', 'body' => '<p>Body</p>',
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    public function test_article_views_are_recorded_without_personal_data(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Referer' => 'https://www.google.com/search?q=secret'])
            ->get(route('article.show', $this->article))->assertOk();

        $event = AnalyticsEvent::sole();
        $this->assertSame(AnalyticsEvent::VIEW, $event->type);
        $this->assertSame($this->article->id, $event->article_id);
        $this->assertSame('/news/measured-story', $event->path);
        $this->assertSame('google.com', $event->referrer_host);
        $this->assertSame('mobile', $event->device);
        $this->assertStringNotContainsString('127.0.0.1', json_encode($event->toArray()));
    }

    public function test_bots_admins_missing_pages_and_api_calls_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get(route('home'))->assertOk();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/news/nope')->assertNotFound();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get(route('api.market'))->assertOk();
        $this->actingAs($this->admin())->withHeaders(['User-Agent' => self::BROWSER])->get(route('home'))->assertOk();

        $this->assertSame(0, AnalyticsEvent::count());
    }

    public function test_shares_are_recorded_and_reads_count_once_per_visitor(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER]);

        $this->postJson(route('api.track'), ['type' => 'share', 'channel' => 'whatsapp', 'article_id' => $this->article->id])->assertNoContent();
        $this->postJson(route('api.track'), ['type' => 'read', 'article_id' => $this->article->id])->assertNoContent();
        $this->postJson(route('api.track'), ['type' => 'read', 'article_id' => $this->article->id])->assertNoContent();

        $this->assertSame(1, AnalyticsEvent::where('type', 'share')->where('channel', 'whatsapp')->count());
        $this->assertSame(1, AnalyticsEvent::where('type', 'read')->count());
    }

    public function test_tracking_rejects_unknown_events(): void
    {
        $this->postJson(route('api.track'), ['type' => 'view', 'article_id' => $this->article->id])->assertUnprocessable();
        $this->postJson(route('api.track'), ['type' => 'share', 'article_id' => $this->article->id])->assertUnprocessable();
        $this->postJson(route('api.track'), ['type' => 'read', 'article_id' => 999])->assertNotFound();
    }

    public function test_a_like_can_be_added_once_and_removed(): void
    {
        $first = $this->postJson(route('article.like', $this->article))
            ->assertOk()->assertJson(['liked' => true, 'count' => 1])->assertCookie(ArticleLike::COOKIE);
        $visitor = $first->getCookie(ArticleLike::COOKIE)->getValue();

        $this->withCredentials()->withCookie(ArticleLike::COOKIE, $visitor)
            ->postJson(route('article.like', $this->article))
            ->assertOk()->assertJson(['liked' => false, 'count' => 0]);

        $this->assertSame(0, ArticleLike::count());
    }

    public function test_unpublished_articles_cannot_be_liked(): void
    {
        $this->article->update(['status' => 'draft']);

        $this->postJson(route('article.like', $this->article))->assertNotFound();
    }

    public function test_ad_clicks_are_recorded(): void
    {
        $ad = Advertisement::create(['name' => 'A', 'advertiser' => 'B', 'placement' => 'footer', 'url' => 'https://example.com']);

        $this->withHeaders(['User-Agent' => self::BROWSER])->get(route('ad.click', $ad))->assertRedirect('https://example.com');

        $this->assertSame(1, AnalyticsEvent::where('type', AnalyticsEvent::AD_CLICK)->count());
    }

    public function test_report_totals_compare_periods(): void
    {
        $today = now(config('app.newsroom_timezone'));
        AnalyticsEvent::factory()->count(3)->create(['article_id' => $this->article->id, 'visitor_hash' => str_repeat('a', 64)]);
        AnalyticsEvent::factory()->create(['article_id' => $this->article->id]);
        AnalyticsEvent::factory()->count(2)->create(['occurred_on' => $today->copy()->subDays(8)->toDateString()]);

        $report = app(AnalyticsReport::class)->forDays(7);
        $totals = $report['totals']->keyBy('label');

        $this->assertSame(4, $totals['Page views']['value']);
        $this->assertSame(2, $totals['Visitors']['value']);
        $this->assertSame(100, $totals['Page views']['change']);
        $this->assertCount(7, $report['series']);
        $this->assertSame(4, $report['series']->last()['views']);
        $this->assertSame(4, $report['topArticles']->sole()->views_count);
    }

    public function test_dashboard_and_article_list_show_analytics_to_admins_only(): void
    {
        AnalyticsEvent::factory()->create(['article_id' => $this->article->id]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->admin())->get(route('admin.dashboard', ['range' => 7]))
            ->assertOk()->assertSee('Audience · last 7 days')->assertSee('Measured story');
        $this->get(route('admin.articles.index'))->assertOk()->assertSee('Views');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }
}
