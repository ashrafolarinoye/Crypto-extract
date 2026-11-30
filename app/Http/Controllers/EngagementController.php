<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\Article;
use App\Models\ArticleLike;
use App\Services\Analytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Reader interactions sent by the front end: shares, reads and likes. */
class EngagementController extends Controller
{
    public function track(Request $request, Analytics $analytics): Response
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([AnalyticsEvent::SHARE, AnalyticsEvent::READ])],
            'article_id' => ['required', 'integer'],
            'channel' => ['nullable', 'required_if:type,'.AnalyticsEvent::SHARE, Rule::in(AnalyticsEvent::SHARE_CHANNELS)],
        ]);

        $article = Article::live()->findOrFail($data['article_id']);

        $analytics->record($data['type'], $request, [
            'article_id' => $article->id,
            'channel' => $data['type'] === AnalyticsEvent::SHARE ? $data['channel'] : null,
        ]);

        return response()->noContent();
    }

    /** Toggles this browser's like on an article. */
    public function like(Request $request, Article $article): JsonResponse
    {
        abort_unless($article->isLive(), 404);

        $visitor = $request->cookie(ArticleLike::COOKIE);
        $visitor = Str::isUuid($visitor) ? $visitor : (string) Str::uuid();

        $existing = $article->likes()->where('visitor_id', $visitor)->first();
        $existing ? $existing->delete() : $article->likes()->createOrFirst(['visitor_id' => $visitor]);

        return response()
            ->json(['liked' => ! $existing, 'count' => $article->likes()->count()])
            ->cookie(ArticleLike::COOKIE, $visitor, 60 * 24 * 365);
    }
}
