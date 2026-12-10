<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ParsedProducts\SaveParsedProductsRequest;
use App\Http\Response\ResponseContext;
use App\Services\Interfaces\ServiceInterface;
use App\Services\ParsedProductsService;
use Illuminate\Http\JsonResponse;

class SaveParsedProductsController extends ApiController
{
    public function __construct(
        private ParsedProductsService $parsedProductsService,
        ResponseContext $context,
        ?string $resourceClass,
        ?ServiceInterface $service = null,
    ) {
        parent::__construct($context, $service, $resourceClass);
    }

    public function __invoke(SaveParsedProductsRequest $request): JsonResponse
    {
        try {
            $this->parsedProductsService->saveParsedProducts($request);
        } catch (\Throwable $e) {
            $this->context->setMessage($e->getMessage());
        }

        return $this->toJson([]);
    }
}
