<?php

namespace App\Http\Middleware;

use App\Models\AnalyticsEvent;
use App\Models\Article;
use App\Services\Analytics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Records successful public page views after the response has been sent. */
class TrackPageView
{
    public function __construct(private Analytics $analytics) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return;
        }

        $article = $request->route('article');

        $this->analytics->record(AnalyticsEvent::VIEW, $request, [
            'article_id' => $article instanceof Article ? $article->id : null,
        ]);
    }
}
