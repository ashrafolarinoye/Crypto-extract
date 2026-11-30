<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);
            $t->foreignId('article_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('path', 191)->nullable();
            $t->string('referrer_host', 191)->nullable();
            $t->string('channel', 20)->nullable();
            $t->string('device', 10)->nullable();
            $t->char('visitor_hash', 64);
            $t->date('occurred_on');
            $t->timestamp('created_at')->nullable();
            $t->index(['type', 'occurred_on']);
            $t->index(['article_id', 'type']);
        });

        Schema::create('article_likes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->uuid('visitor_id');
            $t->timestamps();
            $t->unique(['article_id', 'visitor_id']);
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_likes');
        Schema::dropIfExists('analytics_events');
    }
};
