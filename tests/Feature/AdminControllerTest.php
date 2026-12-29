<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_redirected_to_admin_login_from_protected_pages(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.products'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_view_admin_customer_or_order_information(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.customers'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.orders'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_open_all_management_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([
            'admin.dashboard',
            'admin.products',
            'admin.categories',
            'admin.brands',
            'admin.orders',
            'admin.payments',
            'admin.inventory',
            'admin.customers',
            'admin.packages',
            'admin.reviews',
            'admin.social-links',
        ] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }
    }

    public function test_admin_can_update_social_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.social-links'))
            ->assertOk()
            ->assertSee('value="https://www.facebook.com/edusales"', false);

        $this->actingAs($admin)
            ->patch(route('admin.social-links.update'), [
                'facebook_url' => 'https://www.facebook.com/example',
                'instagram_url' => 'https://www.instagram.com/example',
                'youtube_url' => 'https://www.youtube.com/@example',
                'whatsapp_url' => 'https://wa.me/8801700000000',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Social links updated.');

        $this->assertDatabaseHas('social_links', [
            'id' => 1,
            'facebook_url' => 'https://www.facebook.com/example',
            'instagram_url' => 'https://www.instagram.com/example',
            'youtube_url' => 'https://www.youtube.com/@example',
            'whatsapp_url' => 'https://wa.me/8801700000000',
        ]);
    }

    public function test_admin_cannot_save_non_https_social_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.social-links'))
            ->patch(route('admin.social-links.update'), [
                'facebook_url' => 'http://www.facebook.com/example',
            ])
            ->assertInvalid([
                'facebook_url' => 'The facebook url field must be a valid URL.',
            ]);

        $this->assertDatabaseHas('social_links', [
            'id' => 1,
            'facebook_url' => 'https://www.facebook.com/edusales',
        ]);
    }

    public function test_customer_cannot_update_social_links(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->patch(route('admin.social-links.update'), [
                'facebook_url' => 'https://www.facebook.com/example',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('social_links', [
            'id' => 1,
            'facebook_url' => 'https://www.facebook.com/edusales',
        ]);
    }

    public function test_admin_can_view_customer_login_and_profile_information(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'name' => 'Registered Customer',
            'email' => 'registered@example.com',
            'phone' => '01700000001',
            'address' => '12 Customer Road',
            'description' => 'College student',
            'role' => 'customer',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers'))
            ->assertOk()
            ->assertSee('Customer Login & Profile Information')
            ->assertSee('registered@example.com')
            ->assertSee('01700000001')
            ->assertSee('12 Customer Road')
            ->assertSee('College student');
    }

    public function test_admin_can_view_order_and_registered_account_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Registered Customer',
            'email' => 'registered@example.com',
            'phone' => '01700000001',
            'address' => '12 Customer Road',
            'description' => 'College student',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'EDU-DETAIL01',
            'customer_name' => 'Checkout Customer',
            'phone' => '01800000002',
            'email' => 'checkout@example.com',
            'address' => '44 Delivery Road',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'notes' => 'Call before delivery',
            'payment_method' => 'Cash on Delivery',
            'status' => 'pending',
            'subtotal' => 200,
            'delivery_charge' => 80,
            'total' => 280,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Exam Notebook',
            'price' => 200,
            'quantity' => 1,
            'total' => 200,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('EDU-DETAIL01')
            ->assertSee('checkout@example.com')
            ->assertSee('44 Delivery Road')
            ->assertSee('Dhanmondi')
            ->assertSee('Call before delivery')
            ->assertSee('registered@example.com')
            ->assertSee('12 Customer Road')
            ->assertSee('College student')
            ->assertSee('Exam Notebook');
    }

    public function test_admin_can_update_product_and_inventory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Notebook',
            'slug' => 'notebook',
            'price' => 100,
            'stock' => 3,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.products.update', $product), [
                'name' => 'Premium Notebook',
                'category_id' => $category->id,
                'price' => 120,
                'discount_price' => 100,
                'stock' => 4,
                'description' => 'Hard cover',
                'specifications' => 'A4',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Premium Notebook', 'stock' => 4]);

        $this->patch(route('admin.inventory.update', $product), ['stock' => 20])
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 20]);
    }

    public function test_admin_can_update_payment_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'user_id' => $admin->id,
            'order_number' => 'EDU-TEST001',
            'customer_name' => 'Test Admin',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'payment_method' => 'bKash',
            'status' => 'pending',
            'subtotal' => 500,
            'delivery_charge' => 80,
            'total' => 580,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.payments.update', $order), [
                'payment_status' => 'paid',
                'transaction_id' => 'TXN-123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid', 'transaction_id' => 'TXN-123']);
    }

    public function test_admin_can_create_category_brand_and_product_package(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Art Supplies', 'slug' => 'art-supplies']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Colour Pencil Set',
            'slug' => 'colour-pencil-set',
            'price' => 250,
            'stock' => 15,
        ]);

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Craft', 'icon' => 'palette'])->assertRedirect();
        $this->post(route('admin.brands.store'), ['name' => 'Study Co'])->assertRedirect();
        $this->post(route('admin.packages.store'), [
            'name' => 'Art Starter Kit',
            'description' => 'A student art bundle',
            'price' => 600,
            'discount_price' => 550,
            'product_ids' => [$product->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Craft']);
        $this->assertDatabaseHas('brands', ['name' => 'Study Co']);
        $this->assertDatabaseHas('student_packages', ['name' => 'Art Starter Kit']);
    }

    public function test_customer_review_is_unapproved_and_verified_after_delivery(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::create(['name' => 'Pencil', 'slug' => 'pencil', 'price' => 20, 'stock' => 10]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'EDU-TEST002',
            'customer_name' => $customer->name,
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'payment_method' => 'Cash on Delivery',
            'status' => 'delivered',
            'subtotal' => 20,
            'delivery_charge' => 80,
            'total' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => 20,
            'quantity' => 1,
            'total' => 20,
        ]);

        $this->actingAs($customer)
            ->post(route('reviews.store', $product), ['rating' => 5, 'body' => 'Great quality'])
            ->assertRedirect();

        $review = Review::firstOrFail();
        $this->assertFalse($review->is_approved);
        $this->assertTrue($review->verified_purchase);
    }

    public function test_disabled_customer_cannot_log_in(): void
    {
        User::factory()->create([
            'email' => 'disabled@example.com',
            'password' => 'password',
            'role' => 'customer',
            'is_active' => false,
        ]);

        $this->post(route('login'), ['contact' => 'disabled@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['contact']);

        $this->assertGuest();
    }
}
