<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\SocialLink;
use App\Models\StudentPackage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'sales' => Order::where('status', 'delivered')->sum('total'),
            'orders' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'completed' => Order::where('status', 'delivered')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'products' => Product::count(),
            'lowStock' => Product::where('stock', '<=', 5)->count(),
            'reviews' => Review::where('is_approved', false)->count(),
            'recent' => Order::latest()->take(8)->get(),
        ]);
    }

    public function socialLinks(): View
    {
        return view('admin.social-links', [
            'socialLinks' => SocialLink::query()->find(1),
        ]);
    }

    public function updateSocialLinks(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'facebook_url' => ['nullable', 'url:https', 'max:2048'],
            'instagram_url' => ['nullable', 'url:https', 'max:2048'],
            'youtube_url' => ['nullable', 'url:https', 'max:2048'],
            'whatsapp_url' => ['nullable', 'url:https', 'max:2048'],
        ]);

        $socialLinks = SocialLink::query()->find(1) ?? new SocialLink;
        $socialLinks->id = 1;
        $socialLinks->fill($validated)->save();

        return back()->with('success', 'Social links updated.');
    }

    public function products()
    {
        return view('admin.products', [
            'products' => Product::with(['category', 'brand'])->latest()->paginate(15),
            'categories' => Category::where('is_active', true)->get(),
            'brands' => Brand::where('is_active', true)->get(),
        ]);
    }

    public function storeProduct(Request $request)
    {
        $data = $this->validatedProductData($request);
        $data['image'] = $this->productImagePath($request) ?? $data['image'] ?? null;
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(5);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = true;
        Product::create($data);

        return back()->with('success', 'Product added successfully.');
    }

    public function updateProduct(Request $request, Product $product)
    {
        $data = $this->validatedProductData($request);
        $data['slug'] = Str::slug($data['name']).'-'.$product->id;
        $data['is_featured'] = $request->boolean('is_featured');
        if ($imagePath = $this->productImagePath($request)) {
            $data['image'] = $imagePath;
        }

        $product->update($data);

        return back()->with('success', 'Product updated successfully.');
    }

    public function destroyProduct(Product $product)
    {
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    public function orders()
    {
        return view('admin.orders', ['orders' => Order::with(['items', 'user'])->latest()->paginate(15)]);
    }

    public function updateOrder(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,processing,shipped,delivered,cancelled'],
        ]);
        $order->update($validated);

        return back()->with('success', 'Order status updated.');
    }

    public function categories()
    {
        return view('admin.categories', ['categories' => Category::latest()->get()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        Category::create($data);

        return back()->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        $category->update($data);

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(Category $category)
    {
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function brands()
    {
        return view('admin.brands', ['brands' => Brand::latest()->get()]);
    }

    public function storeBrand(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $data['slug'] = Str::slug($data['name']);
        Brand::create($data);

        return back()->with('success', 'Brand added.');
    }

    public function updateBrand(Request $request, Brand $brand)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:brands,name,'.$brand->id],
        ]);
        $data['slug'] = Str::slug($data['name']);
        $brand->update($data);

        return back()->with('success', 'Brand updated.');
    }

    public function destroyBrand(Brand $brand)
    {
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }

    public function customers()
    {
        return view('admin.customers', ['customers' => User::where('role', 'customer')->latest()->paginate(15)]);
    }

    public function updateCustomerStatus(Request $request, User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update($validated);

        return back()->with('success', 'Customer account status updated.');
    }

    public function packages()
    {
        return view('admin.packages', [
            'packages' => StudentPackage::latest()->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storePackage(Request $request)
    {
        $data = $this->validatedPackageData($request);
        $data['product_ids'] = $data['product_ids'] ?? [];
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(5);
        $data['image'] = $this->packageImagePath($request);
        $data['is_active'] = true;
        StudentPackage::create($data);

        return back()->with('success', 'Student package created.');
    }

    public function updatePackage(Request $request, StudentPackage $package)
    {
        $data = $this->validatedPackageData($request);
        $data['product_ids'] = $data['product_ids'] ?? [];
        $data['slug'] = Str::slug($data['name']).'-'.$package->id;
        if ($imagePath = $this->packageImagePath($request)) {
            $data['image'] = $imagePath;
        }
        $package->update($data);

        return back()->with('success', 'Student package updated.');
    }

    public function destroyPackage(StudentPackage $package)
    {
        $package->delete();

        return back()->with('success', 'Student package deleted.');
    }

    public function inventory()
    {
        return view('admin.inventory', ['products' => Product::where('stock', '<=', 5)->orderBy('stock')->paginate(20)]);
    }

    public function updateInventory(Request $request, Product $product)
    {
        $validated = $request->validate(['stock' => ['required', 'integer', 'min:0']]);
        $product->update($validated);

        return back()->with('success', 'Stock updated.');
    }

    public function payments()
    {
        return view('admin.payments', ['orders' => Order::latest()->paginate(20)]);
    }

    public function updatePayment(Request $request, Order $order)
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,paid,failed,refunded'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);
        $order->update($validated);

        return back()->with('success', 'Payment details updated.');
    }

    public function reviews()
    {
        return view('admin.reviews', [
            'reviews' => Review::with(['product', 'user'])->latest()->paginate(20),
        ]);
    }

    public function approveReview(Review $review)
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', 'Review approved.');
    }

    public function destroyReview(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }

    private function validatedProductData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'description' => ['nullable', 'string'],
            'specifications' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
    }

    private function validatedPackageData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function productImagePath(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return '/storage/'.$request->file('image')->store('products', 'public');
    }

    private function packageImagePath(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return '/storage/'.$request->file('image')->store('packages', 'public');
    }
}
