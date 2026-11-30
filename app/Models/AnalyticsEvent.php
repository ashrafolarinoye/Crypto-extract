<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsEvent extends Model
{
    use HasFactory, MassPrunable;

    public const VIEW = 'view';

    public const READ = 'read';

    public const SHARE = 'share';

    public const AD_CLICK = 'ad_click';

    public const SHARE_CHANNELS = ['whatsapp', 'telegram', 'x', 'copy'];

    /** Days of raw events kept before pruning. */
    public const RETENTION_DAYS = 400;

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
