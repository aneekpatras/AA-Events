<?php

namespace Database\Seeders;

use App\Models\DiscountTier;
use App\Models\MenuCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Seeds the printed menu. Everything here can be edited later from the admin panel. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            ['Juices & Iced Tea', 'Cold, fresh and fruity: perfect for hot summer events.', [
                ['Peach Iced Tea', 300, 'Chilled black tea with sweet, juicy peach.'],
                ['Lychee Iced Tea', 300, 'Fragrant lychee over crisp iced tea.'],
                ['Mango Juice', 300, 'Thick, sweet mango served ice-cold.'],
                ['Fresh Lemonade', 300, 'Freshly squeezed lemons, lightly sweetened.'],
            ]],
            ['Mocktails', 'Alcohol-free drinks that feel like a celebration.', [
                ['Mini Margarita', 300, 'A zesty, salt-rimmed mocktail with lime and ice.'],
            ]],
            ['Coffee & Tea', 'Nescafe coffee and tea, made fresh right at your event.', [
                ['Cappuccino', 300, 'Rich espresso with silky steamed milk and foam.'],
                ['Café Latte', 300, 'Smooth espresso with creamy steamed milk.'],
                ['Cardamom Coffee', 300, 'Our signature coffee with warm, aromatic cardamom.'],
                ['Karak Chai', 200, 'Strong, creamy, slow-brewed desi chai.'],
                ['Long Black', 300, 'Double espresso over hot water: bold and clean.'],
                ['Espresso', 300, 'A pure, concentrated shot of coffee.'],
            ]],
        ];

        foreach ($menu as $i => [$name, $description, $items]) {
            $category = MenuCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'sort_order' => $i + 1, 'is_active' => true],
            );

            foreach ($items as $j => [$itemName, $price, $itemDescription]) {
                $category->items()->updateOrCreate(
                    ['name' => $itemName],
                    ['price' => $price, 'description' => $itemDescription, 'sort_order' => $j + 1, 'is_active' => true],
                );
            }
        }

        // Example bulk-discount tiers: the owner can change these in the admin panel.
        foreach ([[50, 5], [100, 8], [200, 12], [400, 15]] as [$cups, $percent]) {
            DiscountTier::updateOrCreate(['min_cups' => $cups], ['discount_percent' => $percent, 'is_active' => true]);
        }
    }
}
