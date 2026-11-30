<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;

class PublishScheduledArticles extends Command
{
    protected $signature = 'articles:publish-scheduled';

    protected $description = 'Mark scheduled articles whose publish time has arrived as published';

    public function handle(): int
    {
        $published = 0;

        // Oldest first, so the latest featured story ends up holding the hero slot.
        foreach (Article::dueForPublishing()->orderBy('published_at')->get() as $article) {
            // A publication is not an edit: leave updated_at alone so no "Updated" label appears.
            $article->timestamps = false;
            $article->update(['status' => 'published']);

            if ($article->is_featured) {
                $article->claimFeaturedSlot();
            }

            $published++;
        }

        $this->info("Published {$published} scheduled article(s).");

        return self::SUCCESS;
    }
}
