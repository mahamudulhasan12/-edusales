@extends('store.layout')
@section('title','Shop')
@section('content')
<section class="page-banner"><div class="container"><h1>Shop All Products</h1></div></section>
<div class="container shop-layout">
    <aside class="filter-box">
        <h3>Categories</h3>
        <a @class(['filter-category', 'active' => !request('category')]) href="{{ route('shop', request()->except(['category', 'page'])) }}">All Products</a>
        @foreach($categories as $category)
            <a @class(['filter-category', 'active' => request('category') === $category->slug]) href="{{ route('shop', request()->except(['category', 'page']) + ['category' => $category->slug]) }}">{{ $category->name }}</a>
        @endforeach

        <hr>
        <h3>Price Range</h3>
        <p class="price-range-hint">Drag either handle or enter prices below.</p>
        <form method="GET" action="{{ route('shop') }}" class="price-range-form" data-price-filter>
            <input type="hidden" name="search" value="{{ request('search') }}">
            <input type="hidden" name="category" value="{{ request('category') }}">
            <input type="hidden" name="sort" value="{{ request('sort') }}">

            <div class="price-range-values" aria-live="polite">
                <span>৳<span data-min-label>{{ request('min', $priceMin) }}</span></span>
                <span>৳<span data-max-label>{{ request('max', $priceMax) }}</span></span>
            </div>
            <div class="price-range-control" data-price-range>
                <input id="min-range" class="price-range-slider" type="range" min="{{ $priceMin }}" max="{{ $priceMax }}" step="0.01" value="{{ request('min', $priceMin) }}" data-price-slider="min" aria-label="Minimum product price">
                <input id="max-range" class="price-range-slider" type="range" min="{{ $priceMin }}" max="{{ $priceMax }}" step="0.01" value="{{ request('max', $priceMax) }}" data-price-slider="max" aria-label="Maximum product price">
            </div>

            <div class="price-inputs">
                <label for="min-price">Min price</label>
                <input id="min-price" name="min" type="number" min="{{ $priceMin }}" max="{{ $priceMax }}" step="0.01" value="{{ request('min') }}" placeholder="৳{{ $priceMin }}" data-price-input="min">
                <label for="max-price">Max price</label>
                <input id="max-price" name="max" type="number" min="{{ $priceMin }}" max="{{ $priceMax }}" step="0.01" value="{{ request('max') }}" placeholder="৳{{ $priceMax }}" data-price-input="max">
            </div>
            @error('min')<span class="field-error">{{ $message }}</span>@enderror
            @error('max')<span class="field-error">{{ $message }}</span>@enderror
            <div class="price-filter-actions">
                <button class="btn" type="submit">Apply price</button>
                <a href="{{ route('shop', request()->except(['min', 'max', 'page'])) }}">Clear</a>
            </div>
        </form>
    </aside>

    <div>
        <div class="shop-toolbar">
            <strong>{{ $products->total() }} Products</strong>
            <form method="GET" action="{{ route('shop') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="category" value="{{ request('category') }}">
                <input type="hidden" name="min" value="{{ request('min') }}">
                <input type="hidden" name="max" value="{{ request('max') }}">
                <label for="product-sort">Sort by</label>
                <select id="product-sort" name="sort" onchange="this.form.submit()">
                    <option value="">Latest</option>
                    <option value="low" @selected(request('sort')==='low')>Price: Low to High</option>
                    <option value="high" @selected(request('sort')==='high')>Price: High to Low</option>
                </select>
            </form>
        </div>
        <div class="product-grid">
            @forelse($products as $product)
                <div class="product-card">@include('store.partials.product-card',['product'=>$product])</div>
            @empty
                <p>No products match those filters. Try a wider price range.</p>
            @endforelse
        </div>
        <div style="margin-top:28px">{{ $products->links() }}</div>
    </div>
</div>
@endsection
