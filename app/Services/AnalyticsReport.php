<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Article;
use App\Models\ArticleLike;
use App\Models\ContactSubmission;
use App\Models\Subscriber;
use App\Models\TipSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Aggregates for the admin dashboard. Days are counted in the newsroom timezone. */
class AnalyticsReport
{
    public const RANGES = [7, 30, 90];

    /** @return array<string, mixed> */
    public function forDays(int $days): array
    {
        $end = CarbonImmutable::now(config('app.newsroom_timezone'))->endOfDay();
        $start = $end->subDays($days - 1)->startOfDay();

        $current = $this->totals($start, $end);
        $previous = $this->totals($start->subDays($days), $end->subDays($days));

        return [
            'days' => $days,
            'totals' => collect($current)->map(fn (int $value, string $label) => [
                'label' => $label,
                'value' => $value,
                'change' => $previous[$label] > 0 ? (int) round(($value - $previous[$label]) / $previous[$label] * 100) : null,
            ])->values(),
            'series' => $this->series($start, $days),
            'topArticles' => $this->topArticles($start, $end),
            'topPages' => $this->breakdown('path', AnalyticsEvent::VIEW, $start, $end),
            'referrers' => $this->breakdown('referrer_host', AnalyticsEvent::VIEW, $start, $end),
            'devices' => $this->breakdown('device', AnalyticsEvent::VIEW, $start, $end),
            'channels' => $this->breakdown('channel', AnalyticsEvent::SHARE, $start, $end),
        ];
    }

    /** @return array<string, int> */
    private function totals(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $counts = $this->events($start, $end)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');
        $created = [$start->utc(), $end->utc()];

        return [
            'Page views' => (int) $counts->get(AnalyticsEvent::VIEW, 0),
            // The visitor hash changes daily, so this is the sum of each day's unique visitors.
            'Visitors' => $this->events($start, $end)->where('type', AnalyticsEvent::VIEW)->distinct()->count('visitor_hash'),
            'Article reads' => (int) $counts->get(AnalyticsEvent::READ, 0),
            'Likes' => ArticleLike::whereBetween('created_at', $created)->count(),
            'Shares' => (int) $counts->get(AnalyticsEvent::SHARE, 0),
            'Ad clicks' => (int) $counts->get(AnalyticsEvent::AD_CLICK, 0),
            'New subscribers' => Subscriber::whereBetween('created_at', $created)->count(),
            'Messages & tips' => ContactSubmission::whereBetween('created_at', $created)->count()
                + TipSubmission::whereBetween('created_at', $created)->count(),
        ];
    }

    /** @return Collection<int, array{label: string, views: int, visitors: int}> */
    private function series(CarbonImmutable $start, int $days): Collection
    {
        $rows = $this->events($start, $start->addDays($days - 1))
            ->where('type', AnalyticsEvent::VIEW)
            ->selectRaw('occurred_on, count(*) as views, count(distinct visitor_hash) as visitors')
            ->groupBy('occurred_on')->toBase()->get()->keyBy('occurred_on');

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $rows): array {
            $day = $start->addDays($offset);
            $row = $rows->get($day->toDateString());

            return ['label' => $day->format('j M'), 'views' => (int) ($row->views ?? 0), 'visitors' => (int) ($row->visitors ?? 0)];
        });
    }

    /** @return Collection<int, Article> */
    private function topArticles(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $inRange = fn (string $type) => fn (Builder $q) => $q->where('type', $type)
            ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()]);
        $liked = fn (Builder $q) => $q->whereBetween('created_at', [$start->utc(), $end->utc()]);

        return Article::query()
            ->withCount([
                'analyticsEvents as views_count' => $inRange(AnalyticsEvent::VIEW),
                'analyticsEvents as reads_count' => $inRange(AnalyticsEvent::READ),
                'analyticsEvents as shares_count' => $inRange(AnalyticsEvent::SHARE),
                'likes' => $liked,
            ])
            ->where(fn (Builder $q) => $q->whereHas('analyticsEvents', fn (Builder $e) => $e
                ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()]))
                ->orWhereHas('likes', $liked))
            ->orderByDesc('views_count')->orderByDesc('likes_count')
            ->limit(10)->get();
    }

    /** @return Collection<string, int> */
    private function breakdown(string $column, string $type, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $this->events($start, $end)->where('type', $type)->whereNotNull($column)
            ->selectRaw("{$column} as label, count(*) as n")
            ->groupBy($column)->orderByDesc('n')->limit(8)
            ->pluck('n', 'label')->map(fn ($n) => (int) $n);
    }

    /** @return Builder<AnalyticsEvent> */
    private function events(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return AnalyticsEvent::query()->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()]);
    }
}
