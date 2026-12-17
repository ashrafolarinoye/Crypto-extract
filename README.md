# Crypto-extract# KryptoExtract

Premium African cryptocurrency & financial news publication. Laravel 13 · Blade · SQLite · Tailwind CSS 4 · Alpine.js · Vite.

## Run locally

```powershell
composer install
npm install
copy .env.example .env      # then: php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
npm run build               # or `npm run dev` for hot reload
php artisan serve           # http://127.0.0.1:8000
```

## Pxxl preview

Pxxl's PHP builder does not include Node, so `npm ci` fails with `npm: not found`. `pxxl.toml` installs Composer only and starts `scripts/pxxl-preview.sh`. The Vite build in `public/build` is committed for that reason. Rebuild it locally with `npm run build` after changing CSS or JS, and commit the new `public/build`.

The preview uses SQLite inside the container. Articles and uploads disappear on the next deploy. Do not point this start script at the existing Supabase project.

PHP needs the `pdo_sqlite`, `mbstring`, `fileinfo`, `curl`, `openssl`, `gd` extensions and a CA bundle (`curl.cainfo` / `openssl.cafile`) so the CoinGecko request can use HTTPS.

## CMS

`/admin` — demo login `admin@kryptoextract.test` / `password` (created by the seeder). **Change or remove before deploying.**

Articles (Trix rich-text editor, drafts, scheduling, SEO fields, flags for featured / breaking / sponsored / press release), categories, authors, advertising, media library, and an inbox for subscribers, contact messages and tips.

## Scheduling

Choose **Scheduled** (or a future date) in the article editor. Times are entered in `NEWSROOM_TIMEZONE` (default `Africa/Lagos`) and stored as UTC. An article is visible as soon as its time passes; the scheduler then marks it published and prunes old analytics. In production add one cron entry:

```
* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
```

Locally, run `php artisan schedule:work`.

## Analytics

The admin dashboard shows page views, visitors, article reads, likes, shares, ad clicks, subscribers and messages for the last 7, 30 or 90 days. Measurement is first-party: no analytics cookie, no stored IP address (a daily keyed hash identifies visitors), bots and signed-in admins excluded. Liking an article sets one cookie. Behind a proxy or CDN, configure Laravel's trusted proxies so visitor counts use the real client address.

## Market data

`App\Services\MarketData` uses [Monierate](https://docs.monierate.com) for naira prices of BTC, USDT and USDC when `MONIERATE_API_KEY` is set. CoinGecko's public API fills the rest in US dollars (ETH, BNB, SOL, or everything without a key); set `MARKET_COINGECKO_FILL=false` to show Monierate only. Monierate bills per request, so responses are cached for `MONIERATE_CACHE_SECONDS` (default 300). On failure the last good snapshot is served as "delayed"; with nothing cached the site shows "unavailable". It never fabricates prices.

## SEO

Dynamic titles/descriptions, canonical URLs, Open Graph + Twitter cards, NewsArticle / Organization / Person / BreadcrumbList JSON-LD, `/sitemap.xml`, `/news-sitemap.xml`, `/feed.xml` (RSS), `/robots.txt`. Search and admin are `noindex`; sponsored articles are `noindex, follow`.

## Demo content

All seeded articles, authors, advertisers and quotes are **demonstration content**, not real reporting. Photography is hot-linked from Unsplash. Re-run the seeder or delete via the CMS before launch. The Privacy and Terms pages are templates and need legal review.
