<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('description_ar');
            $table->text('description_en')->nullable();
            $table->string('image_path')->nullable();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->unsignedInteger('max_members')->nullable();
            $table->unsignedTinyInteger('weekly_check_in_day')->default(1);
            $table->string('reward_text_ar')->nullable();
            $table->string('reward_text_en')->nullable();
            $table->enum('status', ['draft', 'open', 'active', 'completed'])->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('challenge_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['active', 'muted', 'removed', 'left'])->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('privacy_consent_at')->nullable();
            $table->timestamps();
            $table->unique(['challenge_id', 'user_id']);
        });

        Schema::create('challenge_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_type', 30)->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
            $table->index(['challenge_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_messages');
        Schema::dropIfExists('challenge_members');
        Schema::dropIfExists('challenges');
    }
};
