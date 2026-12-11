<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $store = $this->activeStore($request);
        $storeReviews = Review::query()
            ->where('store_id', $store->id)
            ->whereNotNull('komentar')
            ->whereRaw("TRIM(komentar) <> ''");
        $ratingCounts = (clone $storeReviews)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');
        $totalFeedback = (clone $storeReviews)->count();
        $repliedFeedback = (clone $storeReviews)->whereNotNull('balasan')->count();
        $lowRatingFeedback = (clone $storeReviews)->where('rating', '<=', 3)->count();

        $filters = $request->validate([
            'rating' => ['sometimes', 'integer', 'between:1,5'],
        ]);
        $rating = isset($filters['rating']) ? (int) $filters['rating'] : null;
        $reviewsQuery = (clone $storeReviews)
            ->with(['buyer', 'order.items'])
            ->latest();

        if ($rating !== null) {
            $reviewsQuery->where('rating', $rating);
        }

        return view('seller.feedback.index', [
            'store' => $store,
            'reviews' => $reviewsQuery->paginate(10)->withQueryString(),
            'rating' => $rating,
            'ratingCounts' => $ratingCounts,
            'totalFeedback' => $totalFeedback,
            'repliedFeedback' => $repliedFeedback,
            'lowRatingFeedback' => $lowRatingFeedback,
        ]);
    }

    private function activeStore(Request $request): Store
    {
        return Store::query()
            ->where('user_id', $request->user()->id)
            ->where('status', StoreStatus::Active->value)
            ->latest('id')
            ->firstOrFail();
    }
}
