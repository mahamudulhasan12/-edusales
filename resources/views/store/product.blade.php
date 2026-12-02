@extends('store.layout')
@section('title',$product->name)
@section('content')
<div class="container product-detail"><div class="detail-image"><img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=900' }}" alt="{{ $product->name }}"></div>
<div class="detail-info"><p>{{ $product->category->name ?? 'Stationery' }}</p><h1>{{ $product->name }}</h1><div class="detail-price">৳{{ number_format($product->discount_price ?: $product->price) }} @if($product->discount_price)<span class="old-price">৳{{ number_format($product->price) }}</span>@endif</div><p class="stock"><i class="fa-solid fa-circle-check"></i> {{ $product->stock > 0 ? 'In Stock ('.$product->stock.')' : 'Out of Stock' }}</p><p>{{ $product->description }}</p>
<form method="POST" action="{{ route('cart.add',$product) }}">@csrf<div style="display:flex;gap:10px;margin:24px 0"><button class="btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button><a href="{{ route('checkout') }}" class="btn btn-yellow">Buy Now</a></div></form>
<div><strong>Specifications</strong><p>{{ $product->specifications ?: 'Original product, quality assured.' }}</p></div></div></div>
<section class="section"><div class="container"><div class="section-head"><h2>Customer Reviews</h2><span>{{ $reviews->count() }} reviews</span></div>
    @forelse($reviews as $review)
        <article class="customer-review"><div class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div><p>{{ $review->body }}</p><strong>{{ $review->user->name }}</strong><span>{{ $review->created_at->format('d M Y') }}</span>@if($review->verified_purchase)<span class="verified-badge"><i class="fa-solid fa-circle-check"></i> Verified purchase</span>@endif</article>
    @empty
        <p>No approved reviews yet. Be the first to share your feedback.</p>
    @endforelse
    @auth
        <form class="review-form" method="POST" action="{{ route('reviews.store', $product) }}">@csrf<h3>Write a review</h3>
            @error('review')<p class="field-error">{{ $message }}</p>@enderror
            <label for="review-rating">Rating</label><select id="review-rating" name="rating" required><option value="">Select stars</option>@foreach(range(5,1) as $rating)<option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} stars</option>@endforeach</select>
            @error('rating')<span class="field-error">{{ $message }}</span>@enderror
            <label for="review-body">Your feedback</label><textarea id="review-body" name="body" rows="4" required>{{ old('body') }}</textarea>
            @error('body')<span class="field-error">{{ $message }}</span>@enderror
            <button class="btn">Submit for approval</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="btn">Login to write a review</a>
    @endauth
</div></section>
<section class="section cards-alt"><div class="container"><div class="section-head"><h2>Related Products</h2></div><div class="product-grid">@foreach($related as $item)<div class="product-card">@include('store.partials.product-card',['product'=>$item])</div>@endforeach</div></div></section>
@endsection
