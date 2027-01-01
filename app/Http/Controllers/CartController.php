<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $items = $this->items($request);
        $subtotal = $items->sum(fn ($item) => ($item->product->discount_price ?? $item->product->price) * $item->quantity);

        return view('store.cart', compact('items', 'subtotal'));
    }

    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        if (! $product->is_active || $product->stock < 1) {
            return $this->unavailableCartResponse($request);
        }

        $item = $this->cartItemsQuery($request)->where('product_id', $product->id)->first();
        if ($item) {
            if ($item->quantity >= min($product->stock, 99)) {
                return $this->unavailableCartResponse($request);
            }

            $item->increment('quantity');
        } else {
            CartItem::create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : $this->cartSessionId($request),
                'product_id' => $product->id,
                'quantity' => 1,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Product added to cart.',
                'cartUrl' => route('cart'),
                'checkoutUrl' => route('checkout'),
                'cartCount' => (int) $this->cartItemsQuery($request)->sum('quantity'),
            ]);
        }

        return back()->with('success', 'Product added to cart.');
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $validated = $request->validate(['quantity' => 'required|integer|min:1|max:99']);
        $this->cartItemsQuery($request)->whereKey($cartItem->getKey())->firstOrFail()->update($validated);

        return back();
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        $this->cartItemsQuery($request)->whereKey($cartItem->getKey())->firstOrFail()->delete();

        return back();
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('redirect', 'checkout');
        }
        $items = $this->items($request);
        $subtotal = $items->sum(fn ($item) => ($item->product->discount_price ?? $item->product->price) * $item->quantity);

        return view('store.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'bkashNumber' => config('services.bkash.number'),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:1000'],
            'district' => ['required', 'string', 'max:50'],
            'upazila' => ['required', 'string', 'max:50'],
            'payment_method' => ['required', 'in:Cash on Delivery,bKash'],
            'transaction_id' => ['exclude_unless:payment_method,bKash', 'required', 'string', 'max:100', 'unique:orders,transaction_id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['payment_method'] === 'bKash' && ! filled(config('services.bkash.number'))) {
            throw ValidationException::withMessages([
                'payment_method' => 'bKash payment is unavailable right now. Please choose Cash on Delivery.',
            ]);
        }

        $order = DB::transaction(function () use ($request, $validated): Order {
            $items = $this->cartItemsQuery($request)
                ->with('product')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            foreach ($items as $item) {
                if (! $item->product?->is_active || $item->quantity > $item->product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => 'A product in your cart is no longer available in the requested quantity.',
                    ]);
                }
            }

            $subtotal = $items->sum(fn ($item) => ($item->product->discount_price ?? $item->product->price) * $item->quantity);
            $delivery = $subtotal >= 1500 ? 0 : 80;
            $total = $subtotal + $delivery;

            $order = Order::create([
                'user_id' => Auth::id(),
                'order_number' => 'EDU-'.strtoupper(Str::random(8)),
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'address' => $validated['address'],
                'district' => $validated['district'],
                'upazila' => $validated['upazila'],
                'notes' => $validated['notes'] ?? null,
                'payment_method' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'] ?? null,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount' => 0,
                'delivery_charge' => $delivery,
                'total' => $total,
            ]);

            foreach ($items as $item) {
                $price = $item->product->discount_price ?? $item->product->price;
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'price' => $price,
                    'quantity' => $item->quantity,
                    'total' => $price * $item->quantity,
                ]);
            }

            $this->cartItemsQuery($request)->delete();

            return $order;
        });

        $message = $validated['payment_method'] === 'bKash'
            ? 'Order submitted. Your bKash transaction ID will be verified by the store.'
            : 'Order confirmed successfully.';

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    private function items(Request $request): Collection
    {
        return $this->cartItemsQuery($request)->with('product')->get();
    }

    private function cartItemsQuery(Request $request): Builder
    {
        return CartItem::query()->when(
            Auth::check(),
            fn (Builder $query) => $query->where('user_id', Auth::id()),
            fn (Builder $query) => $query->where('session_id', $this->cartSessionId($request)),
        );
    }

    private function cartSessionId(Request $request): string
    {
        $sessionId = $request->session()->get('cart_session_id');

        if (! is_string($sessionId)) {
            $sessionId = $request->session()->getId();
            $request->session()->put('cart_session_id', $sessionId);
        }

        return $sessionId;
    }

    private function unavailableCartResponse(Request $request): JsonResponse|RedirectResponse
    {
        $message = 'This product is currently unavailable.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->withErrors(['product' => $message]);
    }
}
