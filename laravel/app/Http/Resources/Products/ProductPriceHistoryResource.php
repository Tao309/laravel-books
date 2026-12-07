<?php

namespace App\Http\Resources\Products;

use App\Http\Resources\AbstractResource;
use App\Http\Resources\ProductPrices\ProductPriceResource;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\DateService;
use Illuminate\Http\Request;

class ProductPriceHistoryResource extends AbstractResource
{
    public function getArrayData(Request $request): array
    {
        $prices = $this->prices;

        $minPrice = $prices->min(ProductPrice::PARAM_PRICE);

        $minPriceDate = $prices
            ->where(ProductPrice::PARAM_PRICE, $minPrice)
            ->min(ProductPrice::PARAM_DATE);

        return [
            Product::PARAM_SHOP_PRODUCT_ID => $this->shop_product_id,
            Product::PARAM_SHOP_PRODUCT_CODE => $this->shop_product_code,
            'prices' => ProductPriceResource::collection($prices),
            'minPrice' => $minPrice,
            'minPriceDate' => $minPriceDate
                ? DateService::createFromDate($minPriceDate)
                : null,
        ];
    }
}
