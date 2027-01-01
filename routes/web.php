<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductAssistantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StoreController;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'index'])->name('home');
Route::get('/shop', [StoreController::class, 'shop'])->name('shop');
Route::get('/search/suggestions', [StoreController::class, 'suggestions'])->name('search.suggestions');
Route::post('/product-assistant/chat', [ProductAssistantController::class, 'chat'])
    ->middleware('throttle:20,1')
    ->name('product-assistant.chat');
Route::get('/products/{product:slug}', [StoreController::class, 'show'])->name('products.show');
Route::get('/packages/{package:slug}', [StoreController::class, 'package'])->name('packages.show');
Route::get('/page/{page}', [StoreController::class, 'page'])->name('page');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.submit');
Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])->middleware('auth')->name('reviews.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.add');
Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.remove');
Route::get('/checkout', [CartController::class, 'checkout'])->middleware('auth')->name('checkout');
Route::post('/checkout', [CartController::class, 'confirm'])->middleware('auth')->name('checkout.confirm');
Route::post('/payments/sslcommerz/success', [PaymentController::class, 'success'])->name('payments.sslcommerz.success');
Route::post('/payments/sslcommerz/fail', [PaymentController::class, 'fail'])->name('payments.sslcommerz.fail');
Route::post('/payments/sslcommerz/cancel', [PaymentController::class, 'cancel'])->name('payments.sslcommerz.cancel');
Route::post('/payments/sslcommerz/ipn', [PaymentController::class, 'ipn'])->name('payments.sslcommerz.ipn');

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::get('/my-orders', function () {
        return view('store.orders', ['orders' => Order::where('user_id', Auth::id())->latest()->get()]);
    })->name('orders.index');
    Route::get('/orders/{order}', function (Order $order) {
        abort_unless($order->user_id === Auth::id() || Auth::user()?->role === 'admin', 403);

        return view('store.order', ['order' => $order->load('items')]);
    })->name('orders.show');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])->name('products.destroy');
    Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
    Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
    Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
    Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
    Route::get('/brands', [AdminController::class, 'brands'])->name('brands');
    Route::post('/brands', [AdminController::class, 'storeBrand'])->name('brands.store');
    Route::patch('/brands/{brand}', [AdminController::class, 'updateBrand'])->name('brands.update');
    Route::delete('/brands/{brand}', [AdminController::class, 'destroyBrand'])->name('brands.destroy');
    Route::get('/customers', [AdminController::class, 'customers'])->name('customers');
    Route::patch('/customers/{user}/status', [AdminController::class, 'updateCustomerStatus'])->name('customers.status');
    Route::get('/packages', [AdminController::class, 'packages'])->name('packages');
    Route::post('/packages', [AdminController::class, 'storePackage'])->name('packages.store');
    Route::patch('/packages/{package}', [AdminController::class, 'updatePackage'])->name('packages.update');
    Route::delete('/packages/{package}', [AdminController::class, 'destroyPackage'])->name('packages.destroy');
    Route::get('/inventory', [AdminController::class, 'inventory'])->name('inventory');
    Route::patch('/inventory/{product}', [AdminController::class, 'updateInventory'])->name('inventory.update');
    Route::get('/payments', [AdminController::class, 'payments'])->name('payments');
    Route::patch('/payments/{order}', [AdminController::class, 'updatePayment'])->name('payments.update');
    Route::get('/reviews', [AdminController::class, 'reviews'])->name('reviews');
    Route::patch('/reviews/{review}/approve', [AdminController::class, 'approveReview'])->name('reviews.approve');
    Route::delete('/reviews/{review}', [AdminController::class, 'destroyReview'])->name('reviews.destroy');
    Route::get('/social-links', [AdminController::class, 'socialLinks'])->name('social-links');
    Route::patch('/social-links', [AdminController::class, 'updateSocialLinks'])->name('social-links.update');
});
