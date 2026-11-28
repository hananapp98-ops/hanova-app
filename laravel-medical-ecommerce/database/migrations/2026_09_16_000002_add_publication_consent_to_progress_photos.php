<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_progress_photos', function (Blueprint $table) {
            $table->boolean('consent_for_publication')->default(false)->after('consent_for_discount');
        });

        Schema::table('before_after_stories', function (Blueprint $table) {
            $table->foreignId('source_progress_photo_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('patient_progress_photos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('before_after_stories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_progress_photo_id');
        });
        Schema::table('patient_progress_photos', function (Blueprint $table) {
            $table->dropColumn('consent_for_publication');
        });
    }
};
