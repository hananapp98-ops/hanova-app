<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfferResource;
use App\Http\Resources\ProductResource;
use App\Models\AppSetting;
use App\Models\BeforeAfterStory;
use App\Models\Challenge;
use App\Models\Concern;
use App\Models\Product;
use App\Services\OfferService;
use App\Support\BeautyCareCopy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __invoke(Request $request, OfferService $offerService)
    {
        $lang = $request->header('Accept-Language', 'ar');
        $lang = str_starts_with((string) $lang, 'en') ? 'en' : 'ar';
        $products = Product::with('concerns')
            ->withCount('visibleReviews')
            ->withAvg('visibleReviews as visible_reviews_avg_rating', 'rating')
            ->latest()
            ->limit(50)
            ->get();
        $categories = Concern::query()
            ->where('is_active', true)
            ->orderBy($lang === 'en' ? 'name_en' : 'name_ar')
            ->get()
            ->map(fn (Concern $concern) => [
                'id' => $concern->id,
                'name' => BeautyCareCopy::text($lang === 'en' ? $concern->name_en : $concern->name_ar, $lang),
                'slug' => $concern->slug,
                'image' => $concern->image,
                'type' => 'concern',
            ])
            ->values();
        $offers = $offerService->getActiveOffersForUser($request->user('sanctum'));
        $offer = $offers->first();
        $beforeAfter = BeforeAfterStory::published()->orderBy('sort_order')->get()->map(
            fn (BeforeAfterStory $story) => [
                'id' => $story->id,
                'title' => BeautyCareCopy::text($lang === 'en' ? $story->title_en : $story->title_ar, $lang),
                'description' => BeautyCareCopy::text($lang === 'en' ? $story->description_en : $story->description_ar, $lang),
                'before_image' => url(Storage::url($story->before_image)),
                'after_image' => url(Storage::url($story->after_image)),
            ],
        );
        $content = AppSetting::siteContentValues();
        $challenges = Schema::hasTable('challenges')
            ? Challenge::query()
                ->with('doctor:id,name')
                ->withCount(['members as members_count' => fn ($query) => $query->where('challenge_members.status', 'active')])
                ->whereIn('status', ['open', 'active'])
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
                ->orderBy('starts_at')
                ->limit(6)
                ->get()
                ->map(fn (Challenge $challenge) => [
                    'id' => $challenge->id,
                    'title' => BeautyCareCopy::text($lang === 'en' ? $challenge->title_en : $challenge->title_ar, $lang),
                    'description' => BeautyCareCopy::text($lang === 'en' ? $challenge->description_en : $challenge->description_ar, $lang),
                    'image_url' => $challenge->image_path ? url(Storage::url($challenge->image_path)) : null,
                    'status' => $challenge->status,
                    'starts_at' => $challenge->starts_at?->toDateString(),
                    'ends_at' => $challenge->ends_at?->toDateString(),
                    'members_count' => (int) $challenge->members_count,
                    'max_members' => $challenge->max_members,
                    'doctor_name' => $challenge->doctor?->name,
                    'reward_text' => BeautyCareCopy::text($lang === 'en' ? $challenge->reward_text_en : $challenge->reward_text_ar, $lang),
                ])
                ->values()
            : collect();

        return response()->json([
            'data' => [
                'products' => ProductResource::collection($products)->resolve($request),
                'categories' => $categories,
                'active_offer' => $offer ? (new OfferResource($offer))->resolve($request) : null,
                'active_offers' => OfferResource::collection($offers)->resolve($request),
                'before_after' => $beforeAfter,
                'challenges' => $challenges,
                'about_card' => [
                    'title' => $lang === 'en' ? 'About Hanova' : 'نبذة عن Hanova',
                    'description' => $content['site_about_'.$lang],
                ],
                'consultation_banner' => [
                    'title' => $content['home_consultation_title_'.$lang],
                    'description' => $content['home_consultation_description_'.$lang],
                ],
            ],
        ]);
    }
}
