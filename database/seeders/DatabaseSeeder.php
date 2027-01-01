<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StudentPackage;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            $admin->update(['name' => 'Administrator', 'email' => config('admin.email')]);
        } else {
            User::create([
                'name' => 'Administrator',
                'email' => config('admin.email'),
                'password' => Hash::make(Str::random(64)),
                'role' => 'admin',
            ]);
        }

        $categoryNames = ['Books & Notebooks', 'Pens & Pencils', 'Writing Supplies', 'School Accessories', 'Bags & Bottles', 'Art & Craft Supplies'];
        $categoryIcons = ['book', 'pen', 'pen-to-square', 'bag-shopping', 'water', 'palette'];
        $categories = collect();
        foreach ($categoryNames as $index => $name) {
            $categories->push(Category::create(['name' => $name, 'slug' => Str::slug($name), 'icon' => $categoryIcons[$index]]));
        }
        $brand = Brand::create(['name' => 'Edusales Select', 'slug' => 'edusales-select']);

        $products = [
            ['name' => 'Premium Exercise Book', 'price' => 180, 'discount_price' => 145, 'category' => 0, 'image' => 'https://images.unsplash.com/photo-1531346680769-a1d4cfb21e0c?w=800'],
            ['name' => 'Faber-Castell Pencil Set', 'price' => 260, 'discount_price' => 220, 'category' => 1, 'image' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=800'],
            ['name' => 'Smart Geometry Box', 'price' => 550, 'discount_price' => 480, 'category' => 2, 'image' => 'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?w=800'],
            ['name' => 'School Backpack', 'price' => 1250, 'discount_price' => 990, 'category' => 4, 'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800'],
            ['name' => 'Artist Colour Collection', 'price' => 850, 'discount_price' => 720, 'category' => 5, 'image' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=800'],
            ['name' => 'Water Bottle 750ml', 'price' => 420, 'discount_price' => 350, 'category' => 4, 'image' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=800'],
            ['name' => 'Classmate Notebook Pack', 'price' => 390, 'discount_price' => 320, 'category' => 0, 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=800'],
            ['name' => 'Ball Pen Collection', 'price' => 180, 'discount_price' => 150, 'category' => 1, 'image' => 'https://images.unsplash.com/photo-1585336261022-680e295ce3fe?w=800'],
        ];
        foreach ($products as $index => $data) {
            Product::create([
                'category_id' => $categories[$data['category']]['id'],
                'brand_id' => $brand->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => 'High-quality study essential selected for everyday learning.',
                'specifications' => 'Premium quality|Original product|Fast delivery',
                'price' => $data['price'],
                'discount_price' => $data['discount_price'],
                'stock' => 25 - $index,
                'image' => $data['image'],
                'is_featured' => $index < 4,
            ]);
        }

        StudentPackage::create([
            'name' => 'Complete Class 6-8 Package',
            'slug' => 'complete-class-6-8-package',
            'description' => 'All essential books, stationery and accessories in one value package.',
            'price' => 2200,
            'discount_price' => 1890,
            'image' => 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=900',
            'product_ids' => [1, 2, 3, 7],
        ]);
    }
}
