<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        if (Review::where('product_id', $product->id)->where('user_id', $request->user()->id)->exists()) {
            return back()->withErrors(['review' => 'You have already reviewed this product.']);
        }

        $verifiedPurchase = Order::where('user_id', $request->user()->id)
            ->where('status', 'delivered')
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();

        Review::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'rating' => $validated['rating'],
            'body' => $validated['body'],
            'verified_purchase' => $verifiedPurchase,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Thanks for your review. It will appear after admin approval.');
    }
}
