<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ShopType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductPriceCacheService
{
    private const int CACHE_TTL = 3 * 60 * 60;

    private const int BATCH_SIZE = 500;

    public function getPrice(ShopType $shopType, string $productId): ?array
    {
        return $this->getPrices($shopType, [$productId])[$productId] ?? null;
    }

    public function getPrices(ShopType $shopType, array $productIds): array
    {
        $result = [];
        $missingIds = [];

        $disk = Storage::disk('local');

        foreach ($productIds as $productId) {
            $productId = (string) $productId;
            $path = $this->getCachePath($shopType, $productId);

            if (
                ! $disk->exists($path) ||
                now()->timestamp - $disk->lastModified($path) >= self::CACHE_TTL
            ) {
                $missingIds[] = $productId;

                continue;
            }

            $data = json_decode($disk->get($path), true);

            if (is_array($data)) {
                $result[$productId] = $data;
            } else {
                $missingIds[] = $productId;
            }
        }

        $productIds = array_unique(array_map('strval', $productIds));

        foreach (array_chunk($productIds, self::BATCH_SIZE) as $batch) {
            $products = $this->getPriceHistory($batch);

            foreach ($products as $productData) {
                $productId = (string) $productData['shop_product_id'];

                $disk->put(
                    $this->getCachePath($shopType, $productId),
                    json_encode($productData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                );

                $result[$productId] = $productData;
            }
        }

        return $result;
    }

    private function getCachePath(ShopType $shopType, string $productId): string
    {
        return sprintf(
            'product_prices_cache/%s/%s/%s/%s.json',
            $shopType->value,
            substr($productId, 0, 2),
            substr($productId, 2, 2),
            $productId,
        );
    }

    public function getPriceHistory(array $productIds): array
    {
        $products = DB::table('products')
            ->where('shop_id', SessionShopService::getShopId())
            ->whereIn('shop_product_id', $productIds)
            ->select([
                'id',
                'shop_product_id',
            ])
            ->get();

        if ($products->isEmpty()) {
            return [];
        }

        $subRowPrices = DB::table('product_prices')
            ->select([
                'product_id',
                'price',
                'date',
            ])
            ->whereIn('product_id', $products->pluck('id'))
            ->selectRaw('ROW_NUMBER() OVER (
            PARTITION BY product_id
            ORDER BY date DESC
        ) AS row_num');

        $prices = DB::query()
            ->fromSub($subRowPrices, 'ranked_prices')
            ->where('row_num', '<=', 20)
            ->orderBy('product_id')
            ->orderByDesc('date')
            ->get();

        $pricesByProduct = $prices->groupBy('product_id');

        $products = $products->map(function ($product) use ($pricesByProduct) {
            $productPrices = $pricesByProduct->get($product->id, collect());

            $minPrice = $productPrices->firstWhere(
                'price',
                $productPrices->min('price'),
            );

            return [
                'shop_product_id' => (string) $product->shop_product_id,
                'prices' => $productPrices->map(fn ($price) => [
                    'price' => $price->price,
                    'date' => $price->date,
                ])->values()->all(),
                'min_price' => $minPrice?->price,
                'min_price_date' => $minPrice?->date,
            ];
        });

        return $products->values()->all();
    }
}
