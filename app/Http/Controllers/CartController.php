<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function index(Request $request)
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

    public function checkout(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('redirect', 'checkout');
        }
        $items = $this->items($request);
        $subtotal = $items->sum(fn ($item) => ($item->product->discount_price ?? $item->product->price) * $item->quantity);

        return view('store.checkout', compact('items', 'subtotal'));
    }

    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'address' => 'required|string',
            'district' => 'required|string',
            'upazila' => 'required|string',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string',
        ]);
        $items = $this->items($request);
        abort_if($items->isEmpty(), 422);
        $subtotal = $items->sum(fn ($item) => ($item->product->discount_price ?? $item->product->price) * $item->quantity);
        $delivery = $subtotal >= 1500 ? 0 : 80;
        $order = Order::create(array_merge($validated, [
            'user_id' => Auth::id(),
            'order_number' => 'EDU-'.strtoupper(Str::random(8)),
            'status' => 'pending',
            'subtotal' => $subtotal,
            'discount' => 0,
            'delivery_charge' => $delivery,
            'total' => $subtotal + $delivery,
        ]));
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

        return redirect()->route('orders.show', $order)->with('success', 'Order confirmed successfully.');
    }

    private function items(Request $request)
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
