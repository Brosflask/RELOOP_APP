<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sellers can list material they already had (not from a Reloop pickup or purchase).
// source_note says where it came from, so buyers still see an honest origin.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('material_lots', 'source_note')) {
            Schema::table('material_lots', function (Blueprint $table) {
                $table->string('source_note', 255)->nullable()->after('grade');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('material_lots', 'source_note')) {
            Schema::table('material_lots', function (Blueprint $table) {
                $table->dropColumn('source_note');
            });
        }
    }
};
