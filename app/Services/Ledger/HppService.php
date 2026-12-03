<?php

namespace App\Services\Ledger;

use App\Enums\HppGroupType;
use App\Models\Product;
use App\Models\ProductHppItem;
use Illuminate\Support\Facades\DB;

class HppService
{
    /**
     * Sinkronisasi seluruh item bahan per porsi dan kemasan milik menu, lalu hitung ulang cached_hpp_idr & is_boncos.
     *
     * @param  array<int, array{group_type: string, item_name: string, qty_amount?: float|int|string|null, unit_name?: string|null, cost_idr: int}>  $items
     */
    public function syncItems(Product $product, array $items): Product
    {
        return DB::transaction(function () use ($product, $items): Product {
            $product->hppItems()->delete();

            $order = 1;
            $totalHpp = 0;

            foreach ($items as $item) {
                $name = trim((string) ($item['item_name'] ?? ''));
                $cost = max(0, (int) ($item['cost_idr'] ?? 0));
                $group = HppGroupType::from($item['group_type']);

                if ($name === '') {
                    continue;
                }

                $rawQty = $item['qty_amount'] ?? null;
                $qty = ($rawQty !== null && $rawQty !== '' && (float) $rawQty > 0)
                    ? round((float) $rawQty, 2)
                    : null;

                $unit = trim((string) ($item['unit_name'] ?? ''));
                $unitValue = $unit !== '' ? mb_substr($unit, 0, 40) : null;

                ProductHppItem::query()->create([
                    'product_id' => $product->id,
                    'group_type' => $group->value,
                    'item_name' => $name,
                    'qty_amount' => $qty,
                    'unit_name' => $unitValue,
                    'cost_idr' => $cost,
                    'sort_order' => $order++,
                ]);

                $totalHpp += $cost;
            }

            $product->update([
                'cached_hpp_idr' => $totalHpp,
                'is_boncos' => $totalHpp > $product->offline_price_idr,
            ]);

            return $product->fresh(['hppItems']);
        });
    }

    public function refreshBoncosFlag(Product $product): Product
    {
        $product->update([
            'is_boncos' => $product->cached_hpp_idr > $product->offline_price_idr,
        ]);

        return $product;
    }
}
