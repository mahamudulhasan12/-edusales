@extends('store.layout')
@section('title', 'Our Services')
@section('content')
<section class="page-banner services-page-banner">
    <div class="container">
        <h1>Our Services</h1>
        <p>Product shopping, student packages, order updates and helpful customer support—all in one place.</p>
    </div>
</section>

<section class="services-offerings">
    <div class="container">
        <div class="services-section-heading">
            <span class="eyebrow">What we offer</span>
            <h2>Helpful services for students and families</h2>
            <p>Choose what you need, place your order with confidence, and find support whenever you need a hand.</p>
        </div>
        <div class="services-grid">
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-book-open"></i></span><span class="service-card-number">01</span></div>
                <h3>Study essentials in one place</h3>
                <p>Browse books, notebooks, pens, writing supplies, school accessories, bags, bottles and art materials by category.</p>
                <a class="service-card-link" href="{{ route('shop') }}">Browse products <i class="fa-solid fa-arrow-right"></i></a>
            </article>
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-box-open"></i></span><span class="service-card-number">02</span></div>
                <h3>Ready-made student packages</h3>
                <p>Explore packages with included products and clear pricing, making it easier to find several study essentials together.</p>
                <a class="service-card-link" href="{{ route('home') }}#student-packages">Explore packages <i class="fa-solid fa-arrow-right"></i></a>
            </article>
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-cart-shopping"></i></span><span class="service-card-number">03</span></div>
                <h3>Easy online ordering</h3>
                <p>Browse without an account and add items to your cart. Register or sign in at checkout to provide your delivery details and confirm your order.</p>
                <a class="service-card-link" href="{{ route('shop') }}">Start shopping <i class="fa-solid fa-arrow-right"></i></a>
            </article>
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-money-bill-wave"></i></span><span class="service-card-number">04</span></div>
                <h3>Flexible payment options</h3>
                <p>Choose Cash on Delivery or send the order total to the store's bKash number and submit your transaction ID for verification.</p>
                <a class="service-card-link" href="{{ route('page', 'payment') }}">Payment information <i class="fa-solid fa-arrow-right"></i></a>
            </article>
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-truck-fast"></i></span><span class="service-card-number">05</span></div>
                <h3>Delivery and order updates</h3>
                <p>Provide your address at checkout and check your order status from your customer account as it moves through fulfillment.</p>
                <a class="service-card-link" href="{{ route('page', 'shipping') }}">Delivery information <i class="fa-solid fa-arrow-right"></i></a>
            </article>
            <article class="service-card">
                <div class="service-card-top"><span class="service-card-icon"><i class="fa-solid fa-headset"></i></span><span class="service-card-number">06</span></div>
                <h3>Customer help when you need it</h3>
                <p>Contact us with questions about products, packages, orders or policies. Our contact form and WhatsApp link are available online.</p>
                <a class="service-card-link" href="{{ route('page', 'contact') }}">Contact edusales <i class="fa-solid fa-arrow-right"></i></a>
            </article>
        </div>
    </div>
</section>

<section class="services-process">
    <div class="container">
        <div class="services-section-heading">
            <span class="eyebrow">A simple way to shop</span>
            <h2>From your list to your order</h2>
        </div>
        <div class="services-steps">
            <article class="services-step">
                <span>01</span>
                <h3>Find what you need</h3>
                <p>Search products, browse categories or explore a student package.</p>
            </article>
            <article class="services-step">
                <span>02</span>
                <h3>Check out with ease</h3>
                <p>Review your cart, enter delivery details and choose a payment method.</p>
            </article>
            <article class="services-step">
                <span>03</span>
                <h3>Follow your order</h3>
                <p>Sign in to view order details and status, or contact us for assistance.</p>
            </article>
        </div>
    </div>
</section>

<section class="services-cta">
    <div class="container services-cta-inner">
        <div>
            <span class="services-eyebrow">Here to help</span>
            <h2>Ready to make your next study list easier?</h2>
            <p>Explore edusales or get in touch if you have a question.</p>
        </div>
        <div class="services-cta-actions">
            <a class="btn btn-yellow" href="{{ route('shop') }}">Shop products <i class="fa-solid fa-arrow-right"></i></a>
            <a class="services-cta-contact" href="{{ route('page', 'contact') }}">Contact us</a>
        </div>
    </div>
</section>
@endsection
