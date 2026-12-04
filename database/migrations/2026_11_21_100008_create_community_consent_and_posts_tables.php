<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Developer 1: consent for activity in the Community feed, and posts people write themselves.
return new class extends Migration
{
    public function up(): void
    {
        // A failed earlier run on MySQL can leave these behind (DDL is not
        // transactional). This migration has not run yet, so they hold nothing.
        Schema::dropIfExists('community_posts');
        Schema::dropIfExists('activity_shares');

        // App\Enums\ActivitySharing: ask (default), automatic, never.
        if (! Schema::hasColumn('users', 'activity_sharing')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('activity_sharing', 10)->default('ask')->after('active_role');
            });
        }

        // One decision per activity: the owner shared it, or chose to keep it private.
        Schema::create('activity_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type', 20);          // pickup | recycling | product
            $table->unsignedBigInteger('subject_id');    // collection request, processing record or listing id
            $table->string('decision', 10);              // shared | skipped
            $table->timestamps();

            $table->unique(['subject_type', 'subject_id']);
            $table->index('user_id');
        });

        // Posts people write themselves (stay up until deleted, unlike stories).
        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('image_path')->nullable();
            // Foreign key added by 2026_11_21_450001 (listings is created later).
            $table->foreignId('listing_id')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_posts');
        Schema::dropIfExists('activity_shares');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('activity_sharing');
        });
    }
};
