<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_shows_customer_information_before_payment_choices(): void
    {
        config(['services.bkash.number' => '01913242701']);

        $user = User::factory()->create();
        $this->addProductToCart($user);

        $this->actingAs($user)
            ->get(route('checkout'))
            ->assertOk()
            ->assertSeeInOrder([
                'Customer and delivery information',
                'Next: payment method',
                'Choose a payment method',
            ])
            ->assertSee('Postal code')
            ->assertSee('bKash Send Money')
            ->assertSee('01913242701')
            ->assertDontSee('Nagad')
            ->assertDontSee('Rocket');
    }

    public function test_cart_badge_shows_total_quantity_for_signed_in_customer(): void
    {
        $user = User::factory()->create();
        $this->addProductToCart($user, quantity: 3);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Shopping cart, 3 items"', false)
            ->assertSee('data-cart-count aria-hidden="true"', false)
            ->assertSee('3</span>', false);
    }

    public function test_ajax_add_to_cart_returns_updated_total_quantity(): void
    {
        $product = Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen-cart-count',
            'price' => 80,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->postJson(route('cart.add', $product))
            ->assertOk()
            ->assertJsonPath('cartCount', 1);

        $this->postJson(route('cart.add', $product))
            ->assertOk()
            ->assertJsonPath('cartCount', 2);
    }

    public function test_cash_on_delivery_creates_order_and_clears_cart(): void
    {
        $user = User::factory()->create();
        $product = $this->addProductToCart($user);

        $response = $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload());

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success', 'Order confirmed successfully.');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'Cash on Delivery',
            'payment_status' => 'pending',
            'customer_name' => 'Checkout Customer',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $user->id]);
    }

    public function test_bkash_payment_is_unavailable_without_a_receiving_number(): void
    {
        config(['services.bkash.number' => null]);

        $user = User::factory()->create();
        $product = $this->addProductToCart($user);

        $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'bKash',
                'transaction_id' => 'BKASH-TXN-1',
            ]))
            ->assertSessionHasErrors(['payment_method']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_bkash_send_money_submits_transaction_id_and_clears_cart(): void
    {
        config(['services.bkash.number' => '01913242701']);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $product = $this->addProductToCart($user);

        $response = $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'bKash',
                'transaction_id' => 'BKASH-TXN-1',
            ]));

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'bKash',
            'payment_status' => 'pending',
            'transaction_id' => 'BKASH-TXN-1',
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Your bKash transaction ID has been submitted.')
            ->assertSee('BKASH-TXN-1');
    }

    public function test_checkout_rejects_sslcommerz_for_new_orders(): void
    {
        $user = User::factory()->create();
        $product = $this->addProductToCart($user);

        $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'SSLCommerz',
            ]))
            ->assertSessionHasErrors(['payment_method']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_bkash_payment_requires_transaction_id_and_keeps_cart_on_validation_error(): void
    {
        config(['services.bkash.number' => '01913242701']);

        $user = User::factory()->create();
        $product = $this->addProductToCart($user);

        $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'bKash',
            ]))
            ->assertSessionHasErrors(['transaction_id']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_bkash_transaction_id_cannot_be_reused_for_another_order(): void
    {
        config(['services.bkash.number' => '01913242701']);

        $firstUser = User::factory()->create();
        $this->addProductToCart($firstUser);
        $this->actingAs($firstUser)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'bKash',
                'transaction_id' => 'BKASH-REUSED-TXN',
            ]))
            ->assertRedirect();

        $secondUser = User::factory()->create();
        $secondProduct = $this->addProductToCart($secondUser);
        $this->actingAs($secondUser)
            ->post(route('checkout.confirm'), $this->checkoutPayload([
                'payment_method' => 'bKash',
                'transaction_id' => 'BKASH-REUSED-TXN',
            ]))
            ->assertSessionHasErrors(['transaction_id']);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $secondUser->id,
            'product_id' => $secondProduct->id,
        ]);
    }

    public function test_checkout_rejects_products_that_became_unavailable(): void
    {
        $user = User::factory()->create();
        $product = $this->addProductToCart($user, stock: 1, quantity: 2);

        $this->actingAs($user)
            ->post(route('checkout.confirm'), $this->checkoutPayload())
            ->assertSessionHasErrors(['cart']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    private function addProductToCart(User $user, int $price = 500, int $stock = 5, int $quantity = 1): Product
    {
        $product = Product::create([
            'name' => 'Pencil Set',
            'slug' => 'pencil-set-'.$user->id,
            'price' => $price,
            'stock' => $stock,
            'is_active' => true,
        ]);

        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);

        return $product;
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Checkout Customer',
            'phone' => '01700000001',
            'email' => 'checkout@example.com',
            'address' => '12 School Road',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'payment_method' => 'Cash on Delivery',
        ], $overrides);
    }
}
