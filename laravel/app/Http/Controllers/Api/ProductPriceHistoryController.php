<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Products\ProductPriceHistoryRequest;
use App\Http\Resources\Products\ProductPriceHistoryResource;
use App\Http\Response\ResponseContext;
use App\Services\ProductPriceCacheService;
use Illuminate\Http\JsonResponse;

class ProductPriceHistoryController extends ApiController
{
    public function __construct(
        ResponseContext $context,
        private readonly ProductPriceCacheService $productPriceCacheService,
    ) {
        parent::__construct($context, null, ProductPriceHistoryResource::class);
    }

    public function __invoke(ProductPriceHistoryRequest $request): JsonResponse
    {
        $productIds = $request->validationData()['productIds'];

        $products = $this->productPriceCacheService->getPriceHistory($productIds);

        return $this->toJson([
            ResponseContext::ITEMS => $products,
            'meta' => [
                'count' => count($products),
            ],
        ]);
    }
}
