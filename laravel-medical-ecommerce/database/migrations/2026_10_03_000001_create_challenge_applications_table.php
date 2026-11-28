<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->text('eligibility_criteria_ar')->nullable()->after('description_en');
            $table->text('eligibility_criteria_en')->nullable()->after('eligibility_criteria_ar');
        });

        Schema::create('challenge_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('goal');
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('marital_status', 50)->nullable();
            $table->boolean('uses_treatment')->default(false);
            $table->boolean('willing_to_use_products')->default(false);
            $table->string('skin_photo_path')->nullable();
            $table->text('health_notes')->nullable();
            $table->enum('status', ['pending', 'needs_info', 'approved', 'rejected'])->default('pending');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('privacy_consent_at');
            $table->timestamps();
            $table->unique(['challenge_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_applications');
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropColumn(['eligibility_criteria_ar', 'eligibility_criteria_en']);
        });
    }
};
