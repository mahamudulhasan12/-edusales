<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_admin_login_pages_are_separate(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Customer Login')
            ->assertSee('Email or Phone')
            ->assertSee('data-password-toggle="login-password"', false)
            ->assertSee('data-password-icon', false)
            ->assertSee(route('register'), false)
            ->assertDontSee(route('admin.login'), false)
            ->assertDontSee('title="Register"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="contact"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('data-password-toggle="register-password-confirmation"', false)
            ->assertSee('data-password-icon', false);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Admin Login')
            ->assertSee(route('admin.login.submit'), false);
    }

    public function test_guest_sees_login_link_in_store_header(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('href="'.route('login').'" title="Login"', false)
            ->assertSee('fa-right-to-bracket', false)
            ->assertDontSee('href="'.route('profile').'" title="My profile"', false);
    }

    public function test_authenticated_admin_sees_profile_icon_in_store_header(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('href="'.route('profile').'" title="My profile"', false)
            ->assertSee('fa-circle-user', false)
            ->assertDontSee('href="'.route('login').'" title="Login"', false);
    }

    public function test_guests_visiting_the_admin_panel_are_sent_to_admin_login(): void
    {
        $this->get(route('admin.products'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_customer_can_switch_to_admin_without_transferring_guest_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create([
            'email' => 'admin-switch@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $product = Product::create([
            'name' => 'Cart Product',
            'slug' => 'cart-product',
            'price' => 100,
            'stock' => 5,
        ]);
        $cartSessionId = 'customer-cart-session';
        CartItem::create([
            'product_id' => $product->id,
            'session_id' => $cartSessionId,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->withSession(['cart_session_id' => $cartSessionId])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Admin Login');

        $this->post(route('admin.login.submit'), [
            'email' => 'admin-switch@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('cart_items', [
            'session_id' => $cartSessionId,
            'user_id' => null,
        ]);
    }

    public function test_customer_login_rejects_admin_accounts(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->post(route('login'), ['contact' => 'admin@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['contact']);

        $this->assertGuest();
    }

    public function test_admin_login_rejects_customer_accounts(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $this->post(route('admin.login.submit'), ['email' => 'customer@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_customer_login_restores_a_guest_cart_and_returns_to_checkout(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);
        $product = Product::create([
            'name' => 'Graph Paper',
            'slug' => 'graph-paper',
            'price' => 80,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->post(route('cart.add', $product));
        $this->get(route('checkout'))->assertRedirect(route('login'));

        $this->post(route('login'), ['contact' => 'customer@example.com', 'password' => 'password'])
            ->assertRedirect(route('checkout'));

        $this->assertAuthenticatedAs($customer);
        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Graph Paper');
    }

    public function test_admin_login_accepts_admin_accounts(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_login_without_a_pending_destination_opens_the_profile(): void
    {
        $customer = User::factory()->create([
            'email' => 'profile-customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $this->post(route('login'), [
            'contact' => 'profile-customer@example.com',
            'password' => 'password',
        ])->assertRedirect(route('profile'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_authenticated_customer_visiting_the_login_page_is_redirected_to_the_profile(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('login'))
            ->assertRedirect(route('profile'));
    }

    public function test_authenticated_customer_visiting_registration_is_redirected_to_the_profile(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('register'))
            ->assertRedirect(route('profile'));
    }

    public function test_authenticated_admin_visiting_the_admin_login_page_is_redirected_to_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_can_register_and_log_in_with_a_phone_number(): void
    {
        $this->post(route('register'), [
            'name' => 'Phone Customer',
            'contact' => '01700-000002',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('profile'));

        $customer = User::where('phone', '01700000002')->firstOrFail();
        $this->assertNull($customer->email);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'contact' => '01700 000002',
            'password' => 'password',
        ])->assertRedirect(route('profile'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_checkout_prefills_the_customer_saved_profile_information(): void
    {
        $customer = User::factory()->create([
            'name' => 'Saved Customer',
            'email' => 'saved@example.com',
            'phone' => '01700000004',
            'address' => '42 Saved Road',
        ]);
        $product = Product::create([
            'name' => 'Saved Order Product',
            'slug' => 'saved-order-product',
            'price' => 80,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->post(route('cart.add', $product));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('value="Saved Customer"', false)
            ->assertSee('value="01700000004"', false)
            ->assertSee('value="saved@example.com"', false)
            ->assertSee('>42 Saved Road</textarea>', false);
    }

    public function test_registration_after_guest_checkout_preserves_cart_and_completes_order(): void
    {
        $product = Product::create([
            'name' => 'Exercise Book',
            'slug' => 'exercise-book',
            'price' => 100,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->post(route('cart.add', $product));
        $this->get(route('checkout'))->assertRedirect(route('login'));

        $this->post(route('register'), [
            'name' => 'New Customer',
            'contact' => 'new-customer@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('checkout'));

        $customer = User::where('email', 'new-customer@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($customer);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'session_id' => null,
        ]);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Exercise Book');

        $this->post(route('checkout.confirm'), [
            'customer_name' => 'New Customer',
            'phone' => '01700000000',
            'email' => 'new-customer@example.com',
            'address' => '12 Main Street',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'payment_method' => 'Cash on Delivery',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'customer_name' => 'New Customer',
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }
}
