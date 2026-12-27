<?php

namespace Tests\Feature;

use App\Services\MarketData;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.monierate.key' => 'test-key',
            'services.monierate.url' => 'https://api.monierate.com/core',
            'services.monierate.cache_seconds' => 300,
            'services.coingecko.fill' => true,
        ]);
    }

    public function test_monierate_prices_naira_assets_and_coingecko_fills_the_rest(): void
    {
        $this->fakeApis();

        $snapshot = app(MarketData::class)->snapshot();
        $assets = collect($snapshot['assets'])->keyBy('symbol');

        $this->assertSame(['NGN', 'Monierate', 150000000.0, 2.5], [$assets['BTC']['currency'], $assets['BTC']['source'], $assets['BTC']['price'], $assets['BTC']['change']]);
        $this->assertSame(['USD', 'CoinGecko'], [$assets['ETH']['currency'], $assets['ETH']['source']]);
        $this->assertSame(['Monierate', 'CoinGecko'], $snapshot['sources']);
        $this->assertFalse($snapshot['stale']);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://api.monierate.com/core/pairs')
            && $r->hasHeader('api_key', 'test-key') && ! str_contains($r->url(), 'test-key'));
    }

    public function test_responses_are_cached_so_paid_calls_are_not_repeated(): void
    {
        $this->fakeApis();

        app(MarketData::class)->snapshot();
        app(MarketData::class)->snapshot();

        Http::assertSentCount(2);
    }

    public function test_without_a_key_only_coingecko_is_called(): void
    {
        config(['services.monierate.key' => null]);
        $this->fakeApis();

        $snapshot = app(MarketData::class)->snapshot();

        $this->assertSame(['CoinGecko'], $snapshot['sources']);
        Http::assertSentCount(1);
    }

    public function test_coingecko_fill_can_be_switched_off(): void
    {
        config(['services.coingecko.fill' => false]);
        $this->fakeApis();

        $snapshot = app(MarketData::class)->snapshot();

        $this->assertSame(['BTC', 'USDT'], array_column($snapshot['assets'], 'symbol'));
        Http::assertSentCount(1);
    }

    public function test_last_good_prices_are_marked_stale_when_monierate_fails(): void
    {
        config(['services.coingecko.fill' => false]);
        Http::fakeSequence()
            ->push($this->monierate())
            ->push(['status' => 'error', 'message' => 'request_limit_reached'], 429);

        app(MarketData::class)->snapshot();
        $this->travel(10)->minutes();
        // MarketData ages snapshots with time(), which test time travel does not move.
        $cached = cache('market.monierate');
        cache()->put('market.monierate', ['updated_at' => time() - 600] + $cached, 600);

        $snapshot = app(MarketData::class)->snapshot();

        $this->assertTrue($snapshot['stale']);
        $this->assertSame(150000000.0, $snapshot['assets'][0]['price']);
    }

    public function test_nothing_is_invented_when_every_source_fails(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->assertNull(app(MarketData::class)->snapshot());
    }

    public function test_prices_are_formatted_per_currency(): void
    {
        $this->assertSame('₦150,000,000', MarketData::formatPrice(150000000, 'NGN'));
        $this->assertSame('₦1,480.25', MarketData::formatPrice(1480.25, 'NGN'));
        $this->assertSame('$0.9998', MarketData::formatPrice(0.9998));
    }

    public function test_sidebar_shows_real_naira_pairs_in_requested_order_without_an_extra_request(): void
    {
        config(['services.coingecko.fill' => false]);
        Http::fake(['api.monierate.com/*' => Http::response([
            'status' => 'success', 'data' => ['pairs' => [
                ['code' => 'btcngn', 'price' => ['current' => 150000000], 'price_change_percent_24hr' => -1.2],
                ['code' => 'usdcngn', 'price' => ['current' => 1476.90], 'price_change_percent_24hr' => 0],
                ['code' => 'usdngn', 'price' => ['current' => 1479.61], 'price_change_percent_24hr' => 0.43],
                ['code' => 'usdtngn', 'price' => ['current' => 1477.32], 'price_change_percent_24hr' => 0.27],
            ]],
        ])]);

        $snapshot = app(MarketData::class)->snapshot();
        app(MarketData::class)->snapshot();
        Http::assertSentCount(1);
        $this->assertNotContains('USD', array_column($snapshot['assets'], 'symbol'));
        $this->assertContains('USD', array_column($snapshot['naira_pairs'], 'symbol'));
        $html = view('partials.market-panel', ['snapshot' => $snapshot])->render();
        $this->assertStringContainsString('₦1,477.32', $html);
        $this->assertStringContainsString('+0.27%', $html);
        $this->assertStringContainsString('₦1,479.61', $html);
        $this->assertStringContainsString('0.00%', $html);
        $this->assertStringContainsString('-1.20%', $html);
        $this->assertLessThan(strpos($html, 'USD / NGN'), strpos($html, 'USDT / NGN'));
        $this->assertLessThan(strpos($html, 'USDC / NGN'), strpos($html, 'USD / NGN'));
        $this->assertLessThan(strpos($html, 'BTC / NGN'), strpos($html, 'USDC / NGN'));
    }

    public function test_fiat_only_result_is_available_without_inventing_crypto_rates(): void
    {
        config(['services.coingecko.fill' => false]);
        Http::fake(['api.monierate.com/*' => Http::response([
            'status' => 'success', 'data' => ['pairs' => [
                ['code' => 'usdngn', 'price' => ['current' => 1479.61]],
            ]],
        ])]);

        $snapshot = app(MarketData::class)->snapshot();
        $this->assertSame([], $snapshot['assets']);
        $this->assertSame(['USD'], array_column($snapshot['naira_pairs'], 'symbol'));
        $html = view('partials.market-panel', ['snapshot' => $snapshot])->render();
        $this->assertStringContainsString('USD / NGN', $html);
        $this->assertStringContainsString('—', $html);
        $this->assertStringNotContainsString('BTC / NGN', $html);
    }

    public function test_coingecko_prices_are_not_presented_as_naira_pairs(): void
    {
        config(['services.monierate.key' => null]);
        $this->fakeApis();
        $snapshot = app(MarketData::class)->snapshot();
        $this->assertSame([], $snapshot['naira_pairs']);
        $html = view('partials.market-panel', ['snapshot' => $snapshot])->render();
        $this->assertStringContainsString('Naira rates unavailable', $html);
        $this->assertStringNotContainsString('BTC / NGN', $html);
    }

    public function test_old_monierate_cache_still_shows_its_naira_assets(): void
    {
        config(['services.coingecko.fill' => false]);
        cache()->put('market.monierate', ['assets' => [[
            'id' => 'bitcoin', 'symbol' => 'BTC', 'name' => 'Bitcoin', 'price' => 150000000,
            'change' => null, 'currency' => 'NGN', 'source' => 'Monierate', 'market_cap' => null,
        ]], 'updated_at' => time()], 600);
        Http::fake();
        $snapshot = app(MarketData::class)->snapshot();
        $this->assertSame(['BTC'], array_column($snapshot['naira_pairs'], 'symbol'));
        Http::assertNothingSent();
    }

    private function fakeApis(): void
    {
        Http::fake([
            'api.monierate.com/*' => Http::response($this->monierate()),
            'api.coingecko.com/*' => Http::response(['bitcoin' => ['usd' => 100000], 'ethereum' => ['usd' => 4000, 'usd_24h_change' => -1.2]]),
        ]);
    }

    private function monierate(): array
    {
        return ['status' => 'success', 'message' => 'Pairs retrieved.', 'data' => ['count' => 2, 'pairs' => [
            ['code' => 'btcngn', 'price' => ['current' => 150000000], 'price_change_percent_24hr' => 2.5],
            ['code' => 'usdtngn', 'price' => ['current' => 1480.25], 'price_change_percent_24hr' => -0.1],
        ]]];
    }
}
