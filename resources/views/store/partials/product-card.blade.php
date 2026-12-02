<a href="{{ route('products.show',$product) }}" class="product-image">
    @if($product->discount_price)<span class="badge">{{ round((1-$product->discount_price/$product->price)*100) }}% OFF</span>@endif
    <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=800' }}" alt="{{ $product->name }}">
</a>
<div class="product-info"><h3><a href="{{ route('products.show',$product) }}">{{ $product->name }}</a></h3>
<span class="price">৳{{ number_format($product->discount_price ?: $product->price) }}</span>@if($product->discount_price)<span class="old-price">৳{{ number_format($product->price) }}</span>@endif
<div class="card-actions"><form method="POST" action="{{ route('cart.add',$product) }}">@csrf<button><i class="fa-solid fa-cart-plus"></i> Add to Cart</button></form></div>
</div>
