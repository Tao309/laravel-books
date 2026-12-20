<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Book;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\SourceProduct;
use Illuminate\Support\Facades\DB;

class ProductPriceService
{
    public function getPriceHistory(array $productIds): array
    {
        $products = DB::table(Product::TABLE_NAME)
            ->where(Product::PARAM_SHOP_ID, SessionShopService::getShopId())
            ->whereIn(Product::PARAM_SHOP_PRODUCT_ID, $productIds)
            ->select([
                Product::PARAM_ID,
                Product::PARAM_SHOP_PRODUCT_ID,
                Product::PARAM_MIN_PRICE,
                Product::PARAM_MIN_PRICE_DATE,
                Product::PARAM_SOURCE_TYPE,
                Product::PARAM_SOURCE_ID,
            ])
            ->get();

        if ($products->isEmpty()) {
            return [];
        }

        $subRowPrices = DB::table(ProductPrice::TABLE_NAME)
            ->select([
                ProductPrice::PARAM_PRODUCT_ID,
                ProductPrice::PARAM_PRICE,
                ProductPrice::PARAM_DATE,
            ])
            ->whereIn(ProductPrice::PARAM_PRODUCT_ID, $products->pluck(Product::PARAM_ID))
            ->selectRaw('ROW_NUMBER() OVER (
                PARTITION BY product_id
                ORDER BY date DESC
            ) AS row_num');

        $prices = DB::query()
            ->fromSub($subRowPrices, 'ranked_prices')
            ->where('row_num', '<=', 20)
            ->orderBy(ProductPrice::PARAM_PRODUCT_ID)
            ->orderByDesc(ProductPrice::PARAM_DATE)
            ->get();

        $pricesByProduct = $prices->groupBy(ProductPrice::PARAM_PRODUCT_ID);

        $products = $products->map(function ($product) use ($pricesByProduct) {
            $productPrices = $pricesByProduct->get($product->id, collect());

            $sourceType = match ($product->source_type) {
                Book::class => Product::PARAM_BOOK,
                SourceProduct::class => Product::PARAM_SOURCE_PRODUCT,
                default => null
            };

            return [
                Product::PARAM_ID => (string) $product->id,
                Product::PARAM_SHOP_PRODUCT_ID => (string) $product->shop_product_id,
                Product::PARAM_PRICES => $productPrices->map(fn ($price) => [
                    'price' => $price->price,
                    'date' => $price->date,
                ])->values()->all(),
                Product::PARAM_MIN_PRICE => $product->min_price,
                Product::PARAM_MIN_PRICE_DATE => $product->min_price_date,
                Product::PARAM_SOURCE_TYPE => $sourceType,
                Product::PARAM_SOURCE_ID => $product->source_id,
            ];
        });

        return $products->values()->all();
    }
}
