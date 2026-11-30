<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * First-party, cookie-free measurement. No IP address or user agent is stored:
 * visitors are identified by a keyed hash that changes every day.
 */
class Analytics
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp\/|headless|lighthouse|pingdom|uptime|curl|wget|python|httpclient|scrapy|axios|go-http/i';

    /**
     * @param  array{article_id?: ?int, channel?: ?string}  $attributes
     */
    public function record(string $type, Request $request, array $attributes = []): void
    {
        if (! $this->shouldTrack($request)) {
            return;
        }

        $day = $this->today();
        $event = [
            'type' => $type,
            'article_id' => $attributes['article_id'] ?? null,
            'channel' => $attributes['channel'] ?? null,
            'visitor_hash' => $this->visitorHash($request, $day),
            'occurred_on' => $day,
        ];
        $details = [
            'path' => Str::limit('/'.ltrim($request->path(), '/'), 188),
            'referrer_host' => $this->referrerHost($request),
            'device' => $this->device((string) $request->userAgent()),
        ];

        // Measurement must never break a page.
        rescue(function () use ($type, $event, $details): void {
            // A read counts once per visitor, per article, per day.
            $type === AnalyticsEvent::READ
                ? AnalyticsEvent::firstOrCreate($event, $details)
                : AnalyticsEvent::create($event + $details);
        });
    }

    /** Skips bots, prefetches and signed-in staff. */
    public function shouldTrack(Request $request): bool
    {
        $agent = (string) $request->userAgent();
        $purpose = $request->header('Sec-Purpose', $request->header('Purpose', ''));

        return $agent !== ''
            && ! preg_match(self::BOTS, $agent)
            && ! str_contains((string) $purpose, 'prefetch')
            && ! $request->user()?->is_admin;
    }

    public function today(): string
    {
        return now(config('app.newsroom_timezone'))->toDateString();
    }

    private function visitorHash(Request $request, string $day): string
    {
        return hash_hmac('sha256', $day.'|'.$request->ip().'|'.$request->userAgent(), (string) config('app.key'));
    }

    /** External referrers only; on-site navigation is not a traffic source. */
    private function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if (! $host || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return Str::limit(preg_replace('/^www\./i', '', strtolower($host)), 188, '');
    }

    private function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet|android(?!.*mobile)/i', $agent) => 'tablet',
            (bool) preg_match('/mobi|iphone|ipod|android|opera mini/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }
}
