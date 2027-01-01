@extends('store.layout')
@section('title','Home')
@section('content')
<section class="hero"><div class="container hero-grid">
    <div class="hero-banner"><div class="hero-copy"><span>New Academic Year Collection</span><h1>Everything for<br>Bright Students</h1><p>Quality stationery, books and school essentials.</p><a href="{{ route('shop') }}" class="btn btn-yellow">Shop Now <i class="fa-solid fa-arrow-right"></i></a></div></div>
</div></section>

<section class="category-section"><div class="container"><div class="section-head"><div><span class="eyebrow">Find what you need</span><h2>Shop by Category</h2></div><a class="category-browse-link" href="{{ route('shop') }}">Browse all products <span class="category-browse-arrow" aria-hidden="true">→</span></a></div>
    <div class="category-grid">
        @foreach($categories as $category)
            <a class="category-card" href="{{ route('shop', ['category' => $category->slug]) }}"><span class="category-icon"><i class="fa-solid fa-{{ $category->displayIcon() }}"></i></span><strong>{{ $category->name }}</strong><span class="category-arrow" aria-hidden="true">→</span></a>
        @endforeach
        <a class="category-card" href="{{ route('home') }}#student-packages"><span class="category-icon"><i class="fa-solid fa-box-open"></i></span><strong>Student Packages</strong><span class="category-arrow" aria-hidden="true">→</span></a>
    </div>
</div></section>

<section class="section"><div class="container"><div class="section-head"><h2>Featured Products</h2><a href="{{ route('shop') }}">View All <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="product-grid">@foreach($featured as $product)<div class="product-card">@include('store.partials.product-card', ['product'=>$product])</div>@endforeach</div>
</div></section>

<section class="section cards-alt"><div class="container"><div class="section-head"><h2>Best Selling Products</h2><a href="{{ route('shop') }}">View All</a></div>
<div class="product-grid">@foreach($bestSelling as $product)<div class="product-card">@include('store.partials.product-card', ['product'=>$product])</div>@endforeach</div>
</div></section>

<section class="section" id="student-packages"><div class="container"><div class="section-head"><h2>Student Packages</h2><a href="{{ route('shop') }}">Explore Packages</a></div>
<div class="package-grid">@foreach($packages as $package)<article class="package-card"><img src="{{ $package->image }}" alt="{{ $package->name }}"><div class="package-copy"><h3>{{ $package->name }}</h3><p>{{ Str::limit($package->description,90) }}</p><div class="price">৳{{ number_format($package->discount_price ?: $package->price) }}</div><a class="btn" href="{{ route('packages.show',$package) }}" style="margin-top:12px">View Package</a></div></article>@endforeach</div>
</div></section>

<section class="section cards-alt"><div class="container"><div class="section-head"><h2>New Arrivals</h2><a href="{{ route('shop') }}">View All</a></div>
<div class="product-grid">@foreach($newProducts as $product)<div class="product-card">@include('store.partials.product-card', ['product'=>$product])</div>@endforeach</div>
</div></section>

<section class="section reviews"><div class="container"><div class="section-head"><h2>What Our Customers Say</h2></div><div class="review-grid">
<div class="review"><div class="stars">★★★★★</div><p>"Excellent quality and very fast delivery. The package saved me a lot of time."</p><strong>— Rahima Akter</strong></div>
<div class="review"><div class="stars">★★★★★</div><p>"Original products and fair prices. edusales is now my first choice."</p><strong>— Nabil Hasan</strong></div>
<div class="review"><div class="stars">★★★★★</div><p>"Very helpful customer service and a smooth shopping experience."</p><strong>— Tahmid Islam</strong></div>
</div></div></section>
@endsection
