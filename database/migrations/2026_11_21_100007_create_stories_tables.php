<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Developer 1: stories people share (text on a coloured card, or a photo),
// who has seen them, and quick reactions. Stories disappear after 24 hours.
return new class extends Migration
{
    public function up(): void
    {
        // A failed earlier run on MySQL can leave these behind (DDL is not
        // transactional). This migration has not run yet, so they hold nothing.
        Schema::dropIfExists('story_reactions');
        Schema::dropIfExists('story_views');
        Schema::dropIfExists('stories');

        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                              // App\Enums\StoryKind
            $table->string('body', 250)->nullable();                 // text stories
            $table->string('background', 20)->nullable();            // App\Enums\StoryBackground (text stories)
            $table->string('font', 20)->nullable();                  // App\Enums\StoryFont (text stories)
            $table->string('image_path')->nullable();                // photo stories, on the public disk
            $table->string('caption', 200)->nullable();              // photo stories
            // Optional product tag. The foreign key is added by 2026_11_21_450001,
            // because the listings table is created later (Developer 3, 3000xx).
            $table->foreignId('listing_id')->nullable()->index();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['user_id', 'expires_at']);
            $table->index('expires_at');
        });

        Schema::create('story_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['story_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('story_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 20);                          // App\Enums\StoryReactionType
            $table->timestamps();

            $table->unique(['story_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_reactions');
        Schema::dropIfExists('story_views');
        Schema::dropIfExists('stories');
    }
};
