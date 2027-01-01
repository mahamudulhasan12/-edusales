<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'edusales') - Education & Stationery</title>
    <meta name="description" content="edusales - premium school, stationery and student package marketplace">
    @vite(['resources/css/app.css','resources/css/store.css','resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="topbar"><div class="container topbar-inner"><span><i class="fa-solid fa-truck-fast"></i> Free delivery on orders over ৳1500</span><span><i class="fa-solid fa-phone"></i> 01700-000000</span></div></div>
<header class="header">
    <div class="container header-main">
        <a href="{{ route('home') }}" class="logo"><span class="logo-mark">E</span><span>edu<em>sales</em></span></a>
        <div class="search-wrap" data-product-search data-suggestions-url="{{ route('search.suggestions') }}">
            <form action="{{ route('shop') }}" class="search" role="search">
                <input name="search" value="{{ request('search') }}" placeholder="Search for products, books, stationery..." autocomplete="off" aria-label="Search products" aria-autocomplete="list" aria-controls="product-search-suggestions" aria-expanded="false" data-product-search-input>
                <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
            <div class="search-suggestions" id="product-search-suggestions" role="listbox" aria-label="Product suggestions" hidden></div>
        </div>
        <div class="header-actions">
            @auth
                <a href="{{ route('profile') }}" title="My profile"><i class="fa-solid fa-circle-user"></i><span>Profile</span></a>
            @else
                <a href="{{ route('login') }}" title="Login"><i class="fa-solid fa-right-to-bracket"></i><span>Login</span></a>
            @endauth
            <a href="{{ route('cart') }}" class="cart-link" data-cart-link aria-label="Shopping cart, {{ $cartCount }} {{ $cartCount === 1 ? 'item' : 'items' }}">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                <span>Cart</span>
                <span class="cart-count" data-cart-count aria-hidden="true" @if($cartCount === 0) hidden @endif>{{ $cartCount }}</span>
            </a>
        </div>
    </div>
    <nav class="nav"><div class="container nav-inner">
        <div class="category-nav">
            <a href="{{ route('shop') }}" class="category-toggle"><i class="fa-solid fa-bars"></i> Shop by Category <i class="fa-solid fa-angle-down"></i></a>
            <div class="category-dropdown">
                @foreach($navCategories as $category)
                    <a href="{{ route('shop', ['category' => $category->slug]) }}"><i class="fa-solid fa-{{ $category->displayIcon() }}"></i>{{ $category->name }}</a>
                @endforeach
                <a href="{{ route('home') }}#student-packages"><i class="fa-solid fa-box-open"></i> Student Packages</a>
            </div>
        </div>
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('shop') }}">Products</a>
        <a href="{{ route('shop') }}?sort=high">Best Sellers</a>
        <a href="{{ route('page', 'services') }}">Our Services</a>
        <a href="{{ route('page', 'about') }}">About Us</a>
        <a href="{{ route('page', 'contact') }}">Contact</a>
    </div></nav>
</header>
@if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
@if($errors->has('product'))<div class="alert-error" role="alert">{{ $errors->first('product') }}</div>@endif
<main>@yield('content')</main>
<footer>
    <div class="container footer-grid">
        <div>
            <a href="{{ route('home') }}" class="logo footer-logo"><span class="logo-mark">E</span><span>edu<em>sales</em></span></a>
            <p>Your trusted destination for quality education and stationery products.</p>
            @if($socialLinks?->facebook_url || $socialLinks?->instagram_url || $socialLinks?->youtube_url)
                <div class="social-links">
                    @if($socialLinks?->facebook_url)<a href="{{ $socialLinks->facebook_url }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>@endif
                    @if($socialLinks?->instagram_url)<a href="{{ $socialLinks->instagram_url }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>@endif
                    @if($socialLinks?->youtube_url)<a href="{{ $socialLinks->youtube_url }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>@endif
                </div>
            @endif
        </div>
        <div><h4>Quick Links</h4><a href="{{ route('page', 'about') }}">About Us</a><a href="{{ route('page', 'contact') }}">Contact Us</a><a href="{{ route('page', 'faq') }}">FAQ</a></div>
        <div><h4>Customer Policy</h4><a href="{{ route('page', 'privacy') }}">Privacy Policy</a><a href="{{ route('page', 'returns') }}">Return & Refund</a><a href="{{ route('page', 'shipping') }}">Shipping Policy</a></div>
        <div><h4>Contact</h4><p><i class="fa-solid fa-location-dot"></i> Dhaka, Bangladesh</p><p><i class="fa-solid fa-phone"></i> 01700-000000</p><p><i class="fa-solid fa-envelope"></i> hello@edusales.com</p></div>
    </div>
    <div class="footer-bottom container"><span>© {{ date('Y') }} edusales. All rights reserved.</span><span>Cash on Delivery · bKash Send Money</span></div>
</footer>
@if($socialLinks?->whatsapp_url)
    <a class="whatsapp-float" href="{{ $socialLinks->whatsapp_url }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with edusales on WhatsApp" title="Chat on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
@endif
<section class="product-assistant" data-product-assistant data-chat-url="{{ route('product-assistant.chat') }}">
    <div id="product-assistant-panel" class="product-assistant-panel" data-assistant-panel hidden>
        <header class="product-assistant-header">
            <div><strong>AI Product Assistant</strong><span>Product questions and ordering</span></div>
            <button type="button" data-assistant-close aria-label="Close chat"><i class="fa-solid fa-xmark"></i></button>
        </header>
        <div class="product-assistant-messages" data-assistant-messages role="log" aria-live="polite">
            <p class="assistant-message assistant-message-bot">Hi! Tell me a product name and I can share its details, price, and availability.</p>
        </div>
        <form class="product-assistant-form" data-assistant-form>
            <label class="assistant-sr-only" for="product-assistant-input">Ask about a product</label>
            <input id="product-assistant-input" name="message" maxlength="500" placeholder="Ask about a product..." autocomplete="off" required data-assistant-input>
            <button type="submit" aria-label="Send message" data-assistant-send><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>
    <button class="chatbot" type="button" aria-label="Open product assistant" aria-controls="product-assistant-panel" aria-expanded="false" data-assistant-toggle>
        <i class="fa-solid fa-comments"></i>
    </button>
</section>
</body>
</html>
