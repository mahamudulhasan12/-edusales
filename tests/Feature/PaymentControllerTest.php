<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_callback_verifies_transaction_before_marking_order_paid(): void
    {
        config([
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
            'services.sslcommerz.sandbox' => true,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'EDU-PAYMENT1',
                'amount' => '580.00',
                'currency_type' => 'BDT',
                'bank_tran_id' => 'BANK-TRANSACTION-1',
            ]),
        ]);

        [$user, $order, $product] = $this->createOnlineOrder();

        $this->actingAs($user)
            ->post(route('payments.sslcommerz.success'), [
                'tran_id' => $order->order_number,
                'val_id' => 'VALIDATION-1',
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success', 'Payment confirmed successfully.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'transaction_id' => 'BANK-TRANSACTION-1',
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    #[DataProvider('invalidTransactionData')]
    public function test_success_callback_does_not_mark_mismatched_transactions_paid(array $transaction): void
    {
        config([
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
            'services.sslcommerz.sandbox' => true,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response($transaction),
        ]);

        [$user, $order, $product] = $this->createOnlineOrder();

        $this->actingAs($user)
            ->post(route('payments.sslcommerz.success'), [
                'tran_id' => $order->order_number,
                'val_id' => 'VALIDATION-2',
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error', 'The payment could not be verified. The order remains pending.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
            'transaction_id' => null,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public static function invalidTransactionData(): array
    {
        return [
            'provider has not validated payment' => [[
                'status' => 'PENDING',
                'tran_id' => 'EDU-PAYMENT1',
                'amount' => '580.00',
                'currency_type' => 'BDT',
            ]],
            'different transaction reference' => [[
                'status' => 'VALID',
                'tran_id' => 'EDU-OTHER123',
                'amount' => '580.00',
                'currency_type' => 'BDT',
            ]],
            'different amount' => [[
                'status' => 'VALID',
                'tran_id' => 'EDU-PAYMENT1',
                'amount' => '579.00',
                'currency_type' => 'BDT',
            ]],
            'different currency' => [[
                'status' => 'VALID',
                'tran_id' => 'EDU-PAYMENT1',
                'amount' => '580.00',
                'currency_type' => 'USD',
            ]],
        ];
    }

    public function test_ipn_confirms_valid_payment_without_customer_authentication(): void
    {
        config([
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
            'services.sslcommerz.sandbox' => true,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALIDATED',
                'tran_id' => 'EDU-PAYMENT1',
                'amount' => '580.00',
                'currency_type' => 'BDT',
                'bank_tran_id' => 'BANK-TRANSACTION-2',
            ]),
        ]);

        [$user, $order, $product] = $this->createOnlineOrder();

        $this->post(route('payments.sslcommerz.ipn'), [
            'tran_id' => $order->order_number,
            'val_id' => 'VALIDATION-3',
        ])
            ->assertOk()
            ->assertSeeText('Payment confirmed.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'transaction_id' => 'BANK-TRANSACTION-2',
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_fail_and_cancel_callbacks_do_not_change_payment_status(): void
    {
        [$user, $order, $product] = $this->createOnlineOrder();

        $this->post(route('payments.sslcommerz.fail'), ['tran_id' => $order->order_number])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error', 'Payment was not completed. Your order remains pending.');

        $this->post(route('payments.sslcommerz.cancel'), ['tran_id' => $order->order_number])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error', 'Payment was cancelled. Your order remains pending.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /**
     * @return array{0: User, 1: Order, 2: Product}
     */
    private function createOnlineOrder(): array
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Pencil Set',
            'slug' => 'pencil-set',
            'price' => 500,
            'stock' => 5,
            'is_active' => true,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'EDU-PAYMENT1',
            'customer_name' => 'Checkout Customer',
            'phone' => '01700000001',
            'email' => 'checkout@example.com',
            'postal_code' => '1207',
            'address' => '12 School Road',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'payment_method' => 'SSLCommerz',
            'status' => 'pending',
            'payment_status' => 'pending',
            'subtotal' => 500,
            'delivery_charge' => 80,
            'total' => 580,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 500,
            'quantity' => 1,
            'total' => 500,
        ]);
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        return [$user, $order, $product];
    }
}
