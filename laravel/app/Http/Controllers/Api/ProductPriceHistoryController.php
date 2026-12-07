<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Products\ProductPriceHistoryRequest;
use App\Http\Resources\Products\ProductPriceHistoryResource;
use App\Http\Response\ResponseContext;
use App\Repositories\ProductRepository;
use Illuminate\Http\JsonResponse;

class ProductPriceHistoryController extends ApiController
{
    public function __construct(
        ResponseContext $context,
        private readonly ProductRepository $productRepository,
    ) {
        parent::__construct($context, null, ProductPriceHistoryResource::class);
    }

    public function __invoke(ProductPriceHistoryRequest $request): JsonResponse
    {
        $productIds = $request->validationData()['productIds'];

        $products = $this->productRepository->getPriceHistory($productIds);

        return $this->toJson([
            ResponseContext::ITEMS => ProductPriceHistoryResource::collection($products),
            'meta' => [
                'count' => $products->count(),
            ],
        ]);
    }
}
