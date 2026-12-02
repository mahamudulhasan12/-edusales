@extends('store.layout')
@section('title',$package->name)
@section('content')
<div class="container product-detail"><div class="detail-image"><img src="{{ $package->image }}" alt="{{ $package->name }}"></div><div class="detail-info"><h1>{{ $package->name }}</h1><div class="detail-price">৳{{ number_format($package->discount_price ?: $package->price) }}</div><p>{{ $package->description }}</p><a href="{{ route('shop') }}" class="btn">View Included Products</a></div></div>
@if($includedProducts->isNotEmpty())<section class="section cards-alt"><div class="container"><div class="section-head"><h2>Included Products</h2></div><div class="product-grid">@foreach($includedProducts as $product)<div class="product-card">@include('store.partials.product-card',['product'=>$product])</div>@endforeach</div></div></section>@endif
@endsection
