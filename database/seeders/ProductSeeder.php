<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'id' => 1,
                'name' => 'Product (Education / Training)',
                'category' => 'Skill Development',
                'icon' => '🎓',
            ],
            [
                'id' => 2,
                'name' => 'Yoga (Exercise)',
                'category' => 'Zumba & Yoga',
                'icon' => '🧘',
            ],
            [
                'id' => 3,
                'name' => 'Zumba (Exercise)',
                'category' => 'Zumba & Yoga',
                'icon' => '💃',
            ],
            [
                'id' => 4,
                'name' => 'Fashion (Training)',
                'category' => 'Relationships & Lifestyle',
                'icon' => '👗',
            ],
            [
                'id' => 5,
                'name' => 'Cultivation',
                'category' => 'Skill Development',
                'icon' => '🌾',
            ],
            [
                'id' => 6,
                'name' => 'Podcast',
                'category' => 'Stories & Entertainment',
                'icon' => '🎙️',
            ],
            [
                'id' => 7,
                'name' => 'Cook (Home Delivery)',
                'category' => 'Cooking & Food',
                'icon' => '🍲',
            ],
            [
                'id' => 8,
                'name' => 'Cartoon (Kids)',
                'category' => 'Stories & Entertainment',
                'icon' => '🎨',
            ],
            [
                'id' => 9,
                'name' => 'Health',
                'category' => 'And More',
                'icon' => '🏥',
            ],
            [
                'id' => 10,
                'name' => 'Education',
                'category' => 'Education',
                'icon' => '📚',
            ],
            [
                'id' => 11,
                'name' => 'Economic',
                'category' => 'Finance & Economy',
                'icon' => '📈',
            ],
            [
                'id' => 12,
                'name' => 'Classification',
                'category' => 'And More',
                'icon' => '🗂️',
            ],
            [
                'id' => 13,
                'name' => 'Devotion',
                'category' => 'And More',
                'icon' => '🙏',
            ],
            [
                'id' => 14,
                'name' => 'Entertainment',
                'category' => 'Stories & Entertainment',
                'icon' => '🎬',
            ],
            [
                'id' => 15,
                'name' => 'Sports (Local)',
                'category' => 'And More',
                'icon' => '⚽',
            ],
            [
                'id' => 16,
                'name' => 'Story (Billion/Story)',
                'category' => 'Stories & Entertainment',
                'icon' => '📖',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['id' => $product['id']], $product);
        }
    }
}
