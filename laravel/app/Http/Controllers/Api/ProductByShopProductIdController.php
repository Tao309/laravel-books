<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Products\ProductByShopProductIdRequest;
use App\Http\Resources\Products\ProductPriceHistoryResource;
use App\Http\Response\ResponseContext;
use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ProductByShopProductIdController extends ApiController
{
    public function __construct(
        private ProductRepository $productRepository,
        ResponseContext $context,
    ) {
        parent::__construct($context, null, ProductPriceHistoryResource::class);
    }

    public function __invoke(ProductByShopProductIdRequest $request): JsonResponse
    {
        $shopProductId = $request->route(Product::PARAM_SHOP_PRODUCT_ID);

        $success = false;

        try {
            $result = $this->productRepository->findByShopProductId($shopProductId);

            if ($result) {
                $success = true;
            } else {
                $this->context->setMessage('Product is not exists');
            }
        } catch (\Throwable $e) {
            $this->context->setMessage($e->getMessage());
        }

        return $this->toJson($result ? $result->toResource() : [], ResponseAlias::HTTP_OK, $success);
    }
}
