<?php

namespace App\Services;

use App\Models\DiscountTier;
use App\Models\MenuItem;

/**
 * Server-side price calculation. The browser shows a live estimate, but the booking
 * always stores the numbers calculated HERE from database prices.
 */
class PricingService
{
    /**
     * @param  array<int|string,int|string>  $quantities  menu_item_id => cups
     * @return array{lines: array, cups: int, subtotal: int, discount_percent: int, discount_amount: int, total: int}
     */
    public function quote(array $quantities): array
    {
        $quantities = array_filter(array_map('intval', $quantities), fn ($q) => $q > 0);

        $items = MenuItem::active()->whereIn('id', array_keys($quantities))->get()->keyBy('id');

        $lines = [];
        $cups = 0;
        $subtotal = 0;

        foreach ($quantities as $id => $qty) {
            if (! $item = $items->get($id)) {
                continue; // unknown or inactive item: ignored (validation rejects it earlier)
            }
            $lines[] = ['menu_item_id' => $item->id, 'name' => $item->name, 'unit_price' => $item->price, 'quantity' => $qty, 'line_total' => $item->price * $qty];
            $cups += $qty;
            $subtotal += $item->price * $qty;
        }

        $percent = $this->discountPercentFor($cups);
        $discount = (int) round($subtotal * $percent / 100);

        return [
            'lines' => $lines,
            'cups' => $cups,
            'subtotal' => $subtotal,
            'discount_percent' => $percent,
            'discount_amount' => $discount,
            'total' => $subtotal - $discount,
        ];
    }

    /** Highest active tier whose minimum cups has been reached (0 if none). */
    public function discountPercentFor(int $cups): int
    {
        return (int) (DiscountTier::active()->where('min_cups', '<=', $cups)->orderByDesc('min_cups')->value('discount_percent') ?? 0);
    }
}
