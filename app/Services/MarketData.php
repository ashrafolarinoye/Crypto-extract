<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Live prices, cached server-side.
 *
 * Monierate is the primary source (NGN prices) when MONIERATE_API_KEY is set.
 * CoinGecko's public API (USD) covers the assets Monierate does not quote, and
 * everything when there is no key. Never returns fabricated prices: on failure
 * it serves the last good snapshot (marked stale) or nothing.
 */
class MarketData
{
    /** CoinGecko id => [symbol, name]. */
    public const ASSETS = [
        'bitcoin' => ['BTC', 'Bitcoin'],
        'ethereum' => ['ETH', 'Ethereum'],
        'binancecoin' => ['BNB', 'BNB'],
        'solana' => ['SOL', 'Solana'],
        'tether' => ['USDT', 'Tether'],
        'usd-coin' => ['USDC', 'USD Coin'],
    ];

    /** Monierate pair code => crypto asset id, when the provider quotes that pair in naira. */
    private const MONIERATE_PAIRS = [
        'btcngn' => 'bitcoin',
        'ethngn' => 'ethereum',
        'bnbngn' => 'binancecoin',
        'solngn' => 'solana',
        'usdtngn' => 'tether',
        'usdcngn' => 'usd-coin',
    ];

    private const COINGECKO_FRESH = 120; // seconds a CoinGecko snapshot is considered fresh

    private const KEEP = 86400;          // how long we keep a stale fallback

    /** @return array{assets: array, updated_at: int, stale: bool, sources: array<int, string>, naira_pairs: array, naira_updated_at: ?int, naira_stale: bool}|null */
    public function snapshot(): ?array
    {
        $key = config('services.monierate.key');

        $primary = $key
            ? $this->cached('monierate', max(60, (int) config('services.monierate.cache_seconds')), fn () => $this->fetchMonierate($key))
            : null;
        $secondary = ! $key || config('services.coingecko.fill')
            ? $this->cached('coingecko', self::COINGECKO_FRESH, fn () => $this->fetchCoinGecko())
            : null;

        $assets = collect($primary['assets'] ?? [])->concat($secondary['assets'] ?? [])->unique('id');
        // Older cache entries do not yet contain naira_pairs; preserve their real quotes until refresh.
        $nairaPairs = collect($primary['naira_pairs'] ?? $primary['assets'] ?? [])
            ->filter(fn (array $a) => $a['currency'] === 'NGN' && $a['source'] === 'Monierate')->values();
        if ($assets->isEmpty() && $nairaPairs->isEmpty()) {
            return null;
        }

        // Only count the sources that actually contributed a price.
        $used = collect([$primary, $secondary])->filter(fn (?array $part) => $part && (
            (! empty($part['assets']) && $assets->pluck('source')->contains($part['assets'][0]['source']))
            || (! empty($part['naira_pairs']) && $nairaPairs->isNotEmpty())
        ));
        $order = array_flip(array_keys(self::ASSETS));

        return [
            'assets' => $assets->sortBy(fn (array $a) => $order[$a['id']])->values()->all(),
            'updated_at' => $used->min('updated_at'),
            'stale' => $used->contains('stale', true),
            'sources' => $assets->concat($nairaPairs)->pluck('source')->unique()->values()->all(),
            'naira_pairs' => $nairaPairs->all(),
            'naira_updated_at' => $primary['updated_at'] ?? null,
            'naira_stale' => $primary['stale'] ?? false,
        ];
    }

    /**
     * One cached upstream call. Concurrent requests never refresh twice, which matters
     * because Monierate bills per request.
     *
     * @return array{assets: array, updated_at: int, stale: bool}|null
     */
    private function cached(string $source, int $ttl, Closure $fetch): ?array
    {
        $store = "market.{$source}";
        $cached = Cache::get($store);
        if ($cached && (time() - $cached['updated_at']) < $ttl) {
            return $cached + ['stale' => false];
        }

        // Throttle failed attempts so a dead API doesn't slow every page.
        if (! Cache::has("{$store}.backoff")) {
            $fresh = Cache::lock("{$store}.lock", 10)->get(function () use ($store, $fetch) {
                $result = $fetch();
                $result
                    ? Cache::put($store, $result, self::KEEP)
                    : Cache::put("{$store}.backoff", 1, 60);

                return $result;
            });

            if ($fresh) {
                return $fresh + ['stale' => false];
            }
        }

        return $cached ? $cached + ['stale' => true] : null;
    }

    /** @return array{assets: array, updated_at: int}|null */
    private function fetchMonierate(string $key): ?array
    {
        try {
            $res = Http::timeout(4)->acceptJson()->withHeaders(['api_key' => $key])
                ->get(rtrim(config('services.monierate.url'), '/').'/pairs', ['is_active' => 'true']);

            if (! $res->successful() || $res->json('status') !== 'success') {
                // The error code only: never log the key or the request.
                logger()->warning('Monierate request failed', ['status' => $res->status(), 'code' => $res->json('message')]);

                return null;
            }

            $pairs = collect($res->json('data.pairs'))->keyBy(fn ($p) => strtolower($p['code'] ?? ''));

            $assets = [];
            foreach (self::MONIERATE_PAIRS as $code => $id) {
                $pair = $pairs->get($code);
                $price = (float) ($pair['price']['current'] ?? $pair['price']['average'] ?? 0);
                if ($price <= 0) {
                    continue;
                }
                $change = $pair['price_change_percent_24hr'] ?? null;
                $assets[] = $this->asset($id, $price, is_numeric($change) ? (float) $change : null, 'NGN', 'Monierate');
            }

            // USD/NGN is a fiat pair; keep it out of the cryptocurrency asset list.
            $nairaPairs = $assets;
            $usd = $pairs->get('usdngn');
            $usdPrice = (float) ($usd['price']['current'] ?? $usd['price']['average'] ?? 0);
            if ($usdPrice > 0) {
                $change = $usd['price_change_percent_24hr'] ?? null;
                $nairaPairs[] = [
                    'id' => 'us-dollar', 'symbol' => 'USD', 'name' => 'US Dollar',
                    'price' => $usdPrice, 'change' => is_numeric($change) ? (float) $change : null,
                    'currency' => 'NGN', 'source' => 'Monierate', 'market_cap' => null,
                ];
            }

            return $nairaPairs ? ['assets' => $assets, 'naira_pairs' => $nairaPairs, 'updated_at' => time()] : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** @return array{assets: array, updated_at: int}|null */
    private function fetchCoinGecko(): ?array
    {
        try {
            $res = Http::timeout(4)->acceptJson()->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids' => implode(',', array_keys(self::ASSETS)),
                'vs_currencies' => 'usd',
                'include_24hr_change' => 'true',
                'include_market_cap' => 'true',
            ]);
            if (! $res->successful()) {
                return null;
            }
            $data = $res->json();

            $assets = [];
            foreach (array_keys(self::ASSETS) as $id) {
                if (! isset($data[$id]['usd'])) {
                    continue;
                }
                $assets[] = $this->asset(
                    $id,
                    (float) $data[$id]['usd'],
                    isset($data[$id]['usd_24h_change']) ? (float) $data[$id]['usd_24h_change'] : null,
                    'USD',
                    'CoinGecko',
                    $data[$id]['usd_market_cap'] ?? null,
                );
            }

            return $assets ? ['assets' => $assets, 'updated_at' => time()] : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function asset(string $id, float $price, ?float $change, string $currency, string $source, ?float $marketCap = null): array
    {
        [$symbol, $name] = self::ASSETS[$id];

        return compact('id', 'symbol', 'name', 'price', 'change', 'currency', 'source') + ['market_cap' => $marketCap];
    }

    public static function formatPrice(float $p, string $currency = 'USD'): string
    {
        // Naira prices carry kobo until they are large enough for it not to matter.
        $decimals = $currency === 'NGN'
            ? ($p >= 10000 ? 0 : 2)
            : ($p >= 100 ? 0 : ($p >= 1.1 ? 2 : 4));

        return ($currency === 'NGN' ? '₦' : '$').number_format($p, $decimals);
    }
}
