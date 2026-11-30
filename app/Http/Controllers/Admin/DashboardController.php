<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Author;
use App\Models\Subscriber;
use App\Services\AnalyticsReport;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r, AnalyticsReport $report)
    {
        $range = (int) $r->query('range', 30);
        $range = in_array($range, AnalyticsReport::RANGES, true) ? $range : 30;

        $stats = [
            'total' => Article::count(),
            'published' => Article::live()->count(),
            'drafts' => Article::where('status', 'draft')->count(),
            'scheduled' => Article::upcoming()->count(),
            'authors' => Author::count(),
            'ads' => Advertisement::running()->count(),
            'subscribers' => Subscriber::count(),
        ];

        // Articles published per day, last 14 days.
        $days = collect(range(13, 0))->map(function ($d) {
            $day = now()->subDays($d)->startOfDay();

            return ['label' => $day->format('j M'), 'n' => Article::whereIn('status', ['published', 'scheduled'])
                ->whereBetween('published_at', [$day, $day->copy()->endOfDay()])->count()];
        });

        return view('admin.dashboard', [
            'stats' => $stats, 'days' => $days, 'analytics' => $report->forDays($range),
            'recent' => Article::with(['author', 'category'])->orderByDesc('updated_at')->limit(8)->get(),
            'upcoming' => Article::upcoming()->orderBy('published_at')->limit(5)->get(),
        ]);
    }
}
