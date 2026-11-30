<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Developer 1. An admin check of a person for one role (collector, recycler
| or artisan). A new row per attempt, so rejected and revoked attempts stay
| as history. At most one pending or approved row per user and role is
| enforced in VerificationService.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30);                               // RoleName value
            $table->string('status', 20)->default('pending');        // VerificationStatus value
            $table->string('id_type', 40);                            // IdDocumentType value
            $table->string('id_number', 60);
            $table->string('document_path');                          // private 'local' disk, never public
            $table->string('document_name', 255);
            $table->text('applicant_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'role', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
