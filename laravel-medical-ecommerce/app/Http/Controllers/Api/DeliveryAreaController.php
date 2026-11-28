<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryArea;
use Illuminate\Http\Request;

class DeliveryAreaController extends Controller
{
    public function index(Request $request)
    {
        $lang = $request->query('lang', $request->header('Accept-Language', 'ar'));
        $lang = str_starts_with((string) $lang, 'en') ? 'en' : 'ar';

        $areas = DeliveryArea::query()
            ->where('is_active', true)
            ->orderBy($lang === 'en' ? 'name_en' : 'name_ar')
            ->get()
            ->map(fn (DeliveryArea $area) => [
                'id' => $area->id,
                'name' => $lang === 'en' ? $area->name_en : $area->name_ar,
                'name_ar' => $area->name_ar,
                'name_en' => $area->name_en,
                'fee' => (float) $area->fee,
                'fee_usd' => $area->fee_usd !== null ? (float) $area->fee_usd : null,
                'center_latitude' => $area->center_latitude !== null ? (float) $area->center_latitude : null,
                'center_longitude' => $area->center_longitude !== null ? (float) $area->center_longitude : null,
                'radius_km' => $area->radius_km !== null ? (float) $area->radius_km : null,
            ]);

        return response()->json(['data' => $areas]);
    }
}
