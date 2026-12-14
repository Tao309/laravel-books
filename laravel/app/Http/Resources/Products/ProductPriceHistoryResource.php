<?php

namespace App\Http\Resources\Products;

use App\Http\Resources\AbstractResource;
use App\Http\Resources\ProductPrices\ProductPriceResource;
use App\Models\Product;
use App\Services\DateService;
use Illuminate\Http\Request;

class ProductPriceHistoryResource extends AbstractResource
{
    public function getArrayData(Request $request): array
    {
        return [
            Product::PARAM_SHOP_PRODUCT_ID => $this->shop_product_id,
            'prices' => ProductPriceResource::collection($this->prices),
            'minPrice' => $this->min_price,
            'minPriceDate' => $this->min_price_date
                ? DateService::createFromDate($this->min_price_date)
                : null,
        ];
    }
}
