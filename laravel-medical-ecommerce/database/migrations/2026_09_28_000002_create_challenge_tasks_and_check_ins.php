<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenge_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('week_number');
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('instructions_ar');
            $table->text('instructions_en')->nullable();
            $table->date('due_at')->nullable();
            $table->boolean('requires_photo')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->unique(['challenge_id', 'week_number']);
        });

        Schema::create('challenge_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->unique(['challenge_task_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_check_ins');
        Schema::dropIfExists('challenge_tasks');
    }
};
