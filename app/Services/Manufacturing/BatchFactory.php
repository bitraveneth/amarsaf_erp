<?php

namespace App\Services\Manufacturing;

use App\Models\Batch;
use App\Models\Product;
use Illuminate\Support\Carbon;

class BatchFactory
{
    public static function createForProduction(Product $product, ?Carbon $productionDate = null, ?string $line = null): Batch
    {
        $productionDate = ($productionDate ?? now())->startOfDay();

        $expiryDate = null;
        if ($product->shelf_life_months) {
            $expiryDate = $productionDate->copy()->addMonths((int) $product->shelf_life_months);
        }

        return Batch::create([
            'product_id' => $product->id,
            'batch_code' => self::generateBatchCode($product, $productionDate, $line),
            'production_date' => $productionDate->toDateString(),
            'expiry_date' => $expiryDate?->toDateString(),
            'qc_status' => 'pending',
        ]);
    }

    public static function generateBatchCode(Product $product, Carbon $productionDate, ?string $line = null): string
    {
        return BatchCodeGenerator::next($product, $productionDate, $line);
    }

    public static function previewBatchCode(Product $product, ?Carbon $productionDate = null, ?string $line = null): string
    {
        return self::generateBatchCode($product, ($productionDate ?? now())->startOfDay(), $line);
    }
}
