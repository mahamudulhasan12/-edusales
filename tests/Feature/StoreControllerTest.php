<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_icons_for_writing_supplies_and_school_accessories(): void
    {
        Category::create([
            'name' => 'Writing Supplies',
            'slug' => 'writing-supplies',
            'icon' => 'note',
            'is_active' => true,
        ]);
        Category::create([
            'name' => 'School Accessories',
            'slug' => 'school-accessories',
            'icon' => 'bag',
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="fa-solid fa-pen-to-square"', false)
            ->assertSee('class="fa-solid fa-bag-shopping"', false);
    }

    public function test_shop_filters_effective_price_inside_selected_category_and_preserves_filters(): void
    {
        $books = Category::create(['name' => 'Books', 'slug' => 'books']);
        $pens = Category::create(['name' => 'Pens', 'slug' => 'pens']);
        Product::create([
            'category_id' => $books->id,
            'name' => 'Discounted book',
            'slug' => 'discounted-book',
            'price' => 300,
            'discount_price' => 150,
            'stock' => 10,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $books->id,
            'name' => 'Expensive book',
            'slug' => 'expensive-book',
            'price' => 300,
            'stock' => 10,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $pens->id,
            'name' => 'Book-priced pen',
            'slug' => 'book-priced-pen',
            'price' => 150,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->get(route('shop', ['category' => 'books', 'min' => 100, 'max' => 300, 'sort' => 'low']))
            ->assertOk()
            ->assertSee('Discounted book')
            ->assertSee('Expensive book')
            ->assertDontSee('Book-priced pen')
            ->assertSee('class="price-range-control" data-price-range', false)
            ->assertSee('id="max-range" class="price-range-slider" type="range" min="0" max="300" step="0.01" value="300"', false)
            ->assertSee('name="category" value="books"', false)
            ->assertSee('name="sort" value="low"', false)
            ->assertSee('name="min" type="number" min="0" max="300" step="0.01" value="100"', false)
            ->assertSee('name="max" type="number" min="0" max="300" step="0.01" value="300"', false);
    }

    public function test_shop_rejects_a_maximum_price_below_the_minimum(): void
    {
        $this->from(route('shop'))
            ->get(route('shop', ['min' => 250, 'max' => 100]))
            ->assertRedirect(route('shop'))
            ->assertSessionHasErrors(['max']);
    }

    public function test_shop_rejects_a_price_filter_above_the_highest_active_product_price(): void
    {
        Product::create([
            'name' => 'Premium Bag',
            'slug' => 'premium-bag',
            'price' => 120,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->from(route('shop'))
            ->get(route('shop', ['max' => 121]))
            ->assertRedirect(route('shop'))
            ->assertSessionHasErrors(['max']);
    }

    public function test_search_suggestions_only_return_matching_active_products(): void
    {
        Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen',
            'price' => 80,
            'discount_price' => 60,
            'stock' => 5,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Green Pen',
            'slug' => 'green-pen',
            'price' => 90,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->getJson(route('search.suggestions', ['q' => 'pen']))
            ->assertOk()
            ->assertExactJson([
                [
                    'name' => 'Blue Pen',
                    'price' => '60',
                    'url' => route('products.show', ['product' => 'blue-pen']),
                ],
            ]);
    }

    public function test_search_suggestions_return_matching_active_products_for_one_character(): void
    {
        Product::create([
            'name' => 'Blue Pen',
            'slug' => 'blue-pen',
            'price' => 80,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->getJson(route('search.suggestions', ['q' => 'p']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Blue Pen');
    }

    public function test_services_page_describes_edusales_offerings_and_links_to_products_and_contact(): void
    {
        $this->get(route('page', 'services'))
            ->assertOk()
            ->assertSee('Our Services')
            ->assertDontSee('services-hero')
            ->assertDontSee('School shopping, made simpler.')
            ->assertSee('Study essentials in one place')
            ->assertSee('Ready-made student packages')
            ->assertSee('send the order total to the store')
            ->assertSee('bKash number')
            ->assertSee('Delivery and order updates')
            ->assertSee('Customer help when you need it')
            ->assertSee(route('shop'), false)
            ->assertSee(route('page', 'contact'), false);
    }

    public function test_payment_delivery_and_contact_pages_link_back_to_services(): void
    {
        foreach (['payment', 'shipping'] as $page) {
            $this->get(route('page', $page))
                ->assertOk()
                ->assertSee('Back to Our Services')
                ->assertSee(route('page', 'services'), false);
        }

        $this->get(route('page', 'contact'))
            ->assertOk()
            ->assertDontSee('Back to Our Services');
    }

    public function test_homepage_uses_the_social_links_saved_by_admin(): void
    {
        SocialLink::query()->findOrFail(1)->update([
            'facebook_url' => 'https://www.facebook.com/example',
            'instagram_url' => 'https://www.instagram.com/example',
            'youtube_url' => 'https://www.youtube.com/@example',
            'whatsapp_url' => 'https://wa.me/8801700000000',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="https://www.facebook.com/example"', false)
            ->assertSee('href="https://www.instagram.com/example"', false)
            ->assertSee('href="https://www.youtube.com/@example"', false)
            ->assertSee('href="https://wa.me/8801700000000"', false);
    }
}
