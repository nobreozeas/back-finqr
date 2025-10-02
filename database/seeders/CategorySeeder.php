<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $expenseCategories = [
            ['name' => 'Alimentação', 'icon' => 'restaurant-outline', 'color' => '#FF9500', 'type' => 'expense'],
            ['name' => 'Transporte', 'icon' => 'car-outline', 'color' => '#007AFF', 'type' => 'expense'],
            ['name' => 'Lazer', 'icon' => 'game-controller-outline', 'color' => '#AF52DE', 'type' => 'expense'],
            ['name' => 'Saúde', 'icon' => 'heart-outline', 'color' => '#FF3B30', 'type' => 'expense'],
            ['name' => 'Casa', 'icon' => 'home-outline', 'color' => '#34C759', 'type' => 'expense'],
            ['name' => 'Educação', 'icon' => 'school-outline', 'color' => '#FFCC00', 'type' => 'expense'],
            ['name' => 'Compras', 'icon' => 'bag-outline', 'color' => '#FF2D92', 'type' => 'expense'],
            ['name' => 'Outros', 'icon' => 'add-outline', 'color' => '#8E8E93', 'type' => 'expense'],
        ];

        $incomeCategories = [
            ['name' => 'Salário', 'icon' => 'card-outline', 'color' => '#34C759', 'type' => 'income'],
            ['name' => 'Freelance', 'icon' => 'laptop-outline', 'color' => '#007AFF', 'type' => 'income'],
            ['name' => 'Investimentos', 'icon' => 'trending-up-outline', 'color' => '#AF52DE', 'type' => 'income'],
            ['name' => 'Vendas', 'icon' => 'storefront-outline', 'color' => '#FF9500', 'type' => 'income'],
            ['name' => 'Outros', 'icon' => 'add-outline', 'color' => '#8E8E93', 'type' => 'income'],
        ];

        foreach ($expenseCategories as $category) {
            Category::create($category);
        }

        foreach ($incomeCategories as $category) {
            Category::create($category);
        }
    }
}