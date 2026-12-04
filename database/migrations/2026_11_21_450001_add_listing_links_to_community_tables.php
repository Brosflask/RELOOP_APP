<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Developer 1: link stories and community posts to the product they tag.
// Done here, after the listings table exists (Developer 3, 3000xx), so a fresh
// MySQL database can be built in order. Databases that already have the
// foreign key (built before this fix) are left as they are.
return new class extends Migration
{
    private const TABLES = ['stories', 'community_posts'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if ($this->hasListingForeignKey($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreign('listing_id')->references('id')->on('listings')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! $this->hasListingForeignKey($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['listing_id']);
            });
        }
    }

    private function hasListingForeignKey(string $tableName): bool
    {
        return collect(Schema::getForeignKeys($tableName))
            ->contains(fn (array $foreignKey) => $foreignKey['columns'] === ['listing_id']);
    }
};
