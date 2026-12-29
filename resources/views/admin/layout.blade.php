<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width">
    <title>@yield('title', 'Admin') - edusales</title>
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <h2>edusales</h2>
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        <a href="{{ route('admin.products') }}"><i class="fa-solid fa-box"></i> Products</a>
        <a href="{{ route('admin.categories') }}"><i class="fa-solid fa-list"></i> Categories</a>
        <a href="{{ route('admin.brands') }}"><i class="fa-solid fa-tags"></i> Brands</a>
        <a href="{{ route('admin.orders') }}"><i class="fa-solid fa-bag-shopping"></i> Orders</a>
        <a href="{{ route('admin.payments') }}"><i class="fa-solid fa-credit-card"></i> Payments</a>
        <a href="{{ route('admin.inventory') }}"><i class="fa-solid fa-boxes-stacked"></i> Low Stock</a>
        <a href="{{ route('admin.customers') }}"><i class="fa-solid fa-users"></i> Customer Login Information</a>
        <a href="{{ route('admin.packages') }}"><i class="fa-solid fa-gift"></i> Packages</a>
        <a href="{{ route('admin.reviews') }}"><i class="fa-solid fa-star"></i> Reviews</a>
        <a href="{{ route('admin.social-links') }}"><i class="fa-solid fa-share-nodes"></i> Social Links</a>
        <a href="{{ route('home') }}"><i class="fa-solid fa-globe"></i> View Website</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button style="border:0;background:none;color:#fff;padding:12px;font-family:inherit">Logout</button>
        </form>
    </aside>
    <main class="admin-main">
        @if(session('success'))
            <div style="background:#08784f;color:#fff;padding:12px;border-radius:5px">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="admin-errors">
                <strong>Please check the form:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
