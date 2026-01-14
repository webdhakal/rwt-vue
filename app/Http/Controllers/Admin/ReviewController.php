<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Models\PageHistory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use App\Models\Option;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class ReviewController extends Controller
{

    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:title,avg_rating,total_reviews'],
        ]);
        $query = Review::query()
            ->with(['product:id,name,slug'])
            ->select(
                'product_id',
                DB::raw('count(*) as total_reviews'),
                DB::raw('avg(rating) as avg_rating'),
                DB::raw('MAX(id) as latest_review_id')
            )
            ->groupBy('product_id');

        if (request()->has('search')) {
            $query->whereHas('product', function ($query) {
                $query->where('name', 'LIKE', '%'.request('search').'%');
            });
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('latest_review_id');
        }

        $reviews = $query->paginate(10)->withQueryString();


        return Inertia::render('Admin/Review/Index', [
            'reviews' => $reviews,
            'filters' => request()->all(['search', 'field', 'direction']),
        ]);
    }

    public function details(Request $request, $id)
    {

        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:verified_purchased,rating,created_at,is_hidden'],
        ]);
        $query = Review::query()
            ->with(['user:id,name'])
            ->where('product_id', $id);

        $avg_rating = $query->clone()->avg('rating');

        if (request()->has('search')) {
            $query->where('comment', 'LIKE', '%'.request('search').'%')
                ->orWhereHas('user', function ($query) {
                    $query->where('name', 'LIKE', '%'.request('search').'%');
                });
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        $reviews = $query->paginate(10)->withQueryString()->through(function ($review) {
            return [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'name' => $review->user->name,
                'created_at' => $review->created_at->diffForHumans(),
                'is_hidden' => $review->is_hidden,
                'is_edited' => $review->created_at != $review->updated_at,
                'verified_purchased' => $review->verified_purchased,
            ];
        });

        $product = Product::with('image:id,name,path,imageable_id')->where('id', $id)->first();

        return Inertia::render('Admin/Review/Details', [
            'reviews' => $reviews,
            'product' => $product,
            'avg_rating' => $avg_rating,
            'filters' => request()->all(['search', 'field', 'direction']),
        ]);
    }

    public function status()
    {
        try {
            Review::where('id', request('review_id'))->update([
                'is_hidden' => request('is_hidden'),
            ]);
            return redirect()->back()->with([
                'success' => 'Review Status Updated', 'data' => request('is_hidden')
            ]);
        } catch (\Exception $exception) {
            return redirect()->back()->with([
                'error' => 'Something\'s went wrong, please try again later.', 'data' => false
            ]);
        }

    }


}
