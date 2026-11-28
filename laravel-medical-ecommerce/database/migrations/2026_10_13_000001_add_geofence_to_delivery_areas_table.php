<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_areas', function (Blueprint $table) {
            $table->decimal('center_latitude', 10, 7)->nullable()->after('fee_usd');
            $table->decimal('center_longitude', 10, 7)->nullable()->after('center_latitude');
            $table->decimal('radius_km', 8, 2)->nullable()->after('center_longitude');
        });

        foreach ([
            'Mezzeh' => [33.4890, 36.2500, 4.5],
            'Malki' => [33.5190, 36.2740, 2.0],
            'Kafr Sousa' => [33.4980, 36.2870, 3.0],
            'Dummar' => [33.5350, 36.2070, 5.0],
        ] as $name => [$latitude, $longitude, $radius]) {
            DB::table('delivery_areas')->where('name_en', $name)->update([
                'center_latitude' => $latitude,
                'center_longitude' => $longitude,
                'radius_km' => $radius,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('delivery_areas', function (Blueprint $table) {
            $table->dropColumn(['center_latitude', 'center_longitude', 'radius_km']);
        });
    }
};
