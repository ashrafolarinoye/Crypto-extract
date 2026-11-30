<?php

namespace Database\Factories;

use App\Models\AnalyticsEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnalyticsEvent> */
class AnalyticsEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => AnalyticsEvent::VIEW,
            'path' => '/',
            'device' => 'desktop',
            'visitor_hash' => hash('sha256', fake()->uuid()),
            'occurred_on' => now(config('app.newsroom_timezone'))->toDateString(),
        ];
    }
}
