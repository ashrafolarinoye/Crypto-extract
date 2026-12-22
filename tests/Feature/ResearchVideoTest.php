<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResearchVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_videos_are_listed_with_native_playback(): void
    {
        $this->withoutVite();
        Http::fake();

        $directory = storage_path('app/public/videos');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $filename = 'research-preview-'.uniqid().'.mp4';
        file_put_contents($directory.'/'.$filename, 'test');

        try {
            $this->get('/')->assertOk()
                ->assertSee('The research room')
                ->assertSee('video/mp4')
                ->assertSee('storage/videos/'.$filename, false)
                ->assertSee('controls preload="metadata"', false);
        } finally {
            unlink($directory.'/'.$filename);
        }
    }
}
