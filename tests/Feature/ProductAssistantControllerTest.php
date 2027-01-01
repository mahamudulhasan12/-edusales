<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductAssistantControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_product_question_returns_catalog_data_and_gemini_answer(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Blue Pen costs ৳60 and is in stock.']]]],
                ],
            ]),
        ]);

        $product = Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen',
            'description' => 'Smooth writing ball pen.',
            'price' => 80,
            'discount_price' => 60,
            'stock' => 5,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Hidden Notebook',
            'slug' => 'hidden-notebook',
            'description' => 'Private unrelated item.',
            'price' => 120,
            'stock' => 4,
            'is_active' => true,
        ]);

        $this->postJson(route('product-assistant.chat'), [
            'message' => 'What is the price of Blue Pen?',
            'history' => [
                ['role' => 'user', 'text' => 'I need a pen.'],
                ['role' => 'model', 'text' => 'Which one do you mean?'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Blue Pen costs ৳60 and is in stock.')
            ->assertJsonPath('products.0.name', 'Blue Pen')
            ->assertJsonPath('products.0.price', '60')
            ->assertJsonPath('products.0.available', true)
            ->assertJsonPath('products.0.url', route('products.show', ['product' => $product->slug]))
            ->assertJsonPath('products.0.addToCartUrl', route('cart.add', ['product' => $product->id]))
            ->assertJsonPath('checkoutUrl', route('checkout'));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && str_contains($request->body(), 'Blue Pen')
            && str_contains($request->body(), 'I need a pen.')
            && ! str_contains($request->body(), 'Hidden Notebook'));
    }

    public function test_chat_rejects_an_empty_message(): void
    {
        Http::preventStrayRequests();

        $this->postJson(route('product-assistant.chat'), ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message']);
    }

    public function test_chat_reports_when_gemini_is_not_configured(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::preventStrayRequests();

        $this->postJson(route('product-assistant.chat'), ['message' => 'Blue Pen'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'The product assistant is not configured yet. Please contact store support.');
    }

    public function test_chat_reports_gemini_service_errors_without_a_success_reply(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'error' => ['message' => 'Provider error'],
            ], 429),
        ]);

        $this->postJson(route('product-assistant.chat'), ['message' => 'Blue Pen'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'The product assistant is temporarily unavailable. Please try again shortly.');
    }

    public function test_store_layout_shows_chat_after_the_whatsapp_button(): void
    {
        SocialLink::query()->findOrFail(1)->update([
            'whatsapp_url' => 'https://wa.me/8801700000000',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([
                'class="whatsapp-float"',
                'data-product-assistant',
                'id="product-assistant-panel"',
                'data-assistant-toggle',
            ], false)
            ->assertSee('data-chat-url="'.route('product-assistant.chat').'"', false)
            ->assertSee('data-assistant-form', false);
    }

    public function test_product_can_be_added_to_cart_from_chat_and_checkout_is_linked(): void
    {
        $product = Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen',
            'price' => 80,
            'stock' => 1,
            'is_active' => true,
        ]);

        $this->postJson(route('cart.add', $product))
            ->assertOk()
            ->assertJsonPath('message', 'Product added to cart.')
            ->assertJsonPath('cartUrl', route('cart'))
            ->assertJsonPath('checkoutUrl', route('checkout'));

        $cartItem = CartItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(1, $cartItem->quantity);
        $this->assertNotNull($cartItem->session_id);
    }

    public function test_chat_cart_add_rejects_products_that_are_out_of_stock(): void
    {
        $product = Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen',
            'price' => 80,
            'stock' => 0,
            'is_active' => true,
        ]);

        $this->postJson(route('cart.add', $product))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This product is currently unavailable.');

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);

        $this->from(route('products.show', ['product' => $product->slug]))
            ->followingRedirects()
            ->post(route('cart.add', $product))
            ->assertOk()
            ->assertSee('This product is currently unavailable.');
    }
}
