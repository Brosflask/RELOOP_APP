<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Developer 1. One profile per user: where they are and, for collectors,
| recyclers and artisans, the business they run. Login details stay on users.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('region', 30)->nullable()->index();        // GhanaRegion value
            $table->string('town', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('gps_address', 20)->nullable();            // Ghana Post GPS, e.g. GA-123-4567
            $table->string('business_name', 150)->nullable();
            $table->string('business_registration_number', 50)->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
