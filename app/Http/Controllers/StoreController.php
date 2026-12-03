<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StudentPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index()
    {
        return view('store.home', [
            'categories' => Category::where('is_active', true)->get(),
            'featured' => Product::where('is_featured', true)->take(8)->get(),
            'bestSelling' => Product::where('stock', '>', 0)->latest()->take(8)->get(),
            'newProducts' => Product::latest()->take(8)->get(),
            'packages' => StudentPackage::where('is_active', true)->get(),
        ]);
    }

    public function shop(Request $request): View
    {
        $priceBounds = Product::where('is_active', true)
            ->selectRaw('MAX(COALESCE(discount_price, price)) as maximum')
            ->first();
        $priceMax = max(0.01, (float) ($priceBounds?->maximum ?? 5000));

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string'],
            'min' => ['nullable', 'numeric', 'min:0', 'max:'.$priceMax],
            'max' => [
                'nullable',
                'numeric',
                'min:0',
                'max:'.$priceMax,
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if ($request->filled('min') && is_numeric($value) && (float) $value < (float) $request->input('min')) {
                        $fail('Maximum price must be greater than or equal to minimum price.');
                    }
                },
            ],
            'sort' => ['nullable', 'in:low,high'],
        ]);

        $query = Product::with('category')->where('is_active', true);
        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }
        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($category) => $category->where('slug', $filters['category']));
        }
        if (isset($filters['min'])) {
            $query->whereRaw('COALESCE(discount_price, price) >= CAST(? AS DECIMAL(12, 2))', [$filters['min']]);
        }
        if (isset($filters['max'])) {
            $query->whereRaw('COALESCE(discount_price, price) <= CAST(? AS DECIMAL(12, 2))', [$filters['max']]);
        }
        if (($filters['sort'] ?? null) === 'low') {
            $query->orderByRaw('COALESCE(discount_price, price)');
        } elseif (($filters['sort'] ?? null) === 'high') {
            $query->orderByRaw('COALESCE(discount_price, price) desc');
        } else {
            $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        return view('store.shop', [
            'products' => $products,
            'categories' => Category::where('is_active', true)->get(),
            'priceMin' => 0,
            'priceMax' => $priceMax,
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
        ]);
        $query = $validated['q'];

        $suggestions = Product::query()
            ->where('is_active', true)
            ->where('name', 'like', '%'.$query.'%')
            ->orderBy('name')
            ->limit(6)
            ->get(['name', 'slug', 'price', 'discount_price'])
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'price' => number_format((float) ($product->discount_price ?? $product->price)),
                'url' => route('products.show', ['product' => $product->slug]),
            ])
            ->values()
            ->all();

        return response()->json($suggestions);
    }

    public function show(Product $product)
    {
        $related = Product::where('category_id', $product->category_id)->whereKeyNot($product->id)->take(4)->get();
        $reviews = $product->reviews()->where('is_approved', true)->with('user')->latest()->get();

        return view('store.product', ['product' => $product, 'related' => $related, 'reviews' => $reviews]);
    }

    public function package(StudentPackage $package)
    {
        $includedProducts = Product::whereIn('id', $package->product_ids ?? [])->get();

        return view('store.package', ['package' => $package, 'includedProducts' => $includedProducts]);
    }

    public function page(string $page)
    {
        abort_unless(in_array($page, ['about', 'contact', 'faq', 'services', 'privacy', 'terms', 'returns', 'shipping', 'cancellation', 'payment']), 404);

        if ($page === 'about') {
            return view('store.about');
        }

        if ($page === 'contact') {
            return view('store.contact');
        }

        if ($page === 'services') {
            return view('store.services');
        }

        return view('store.page', ['page' => $page]);
    }
}
