<?php

namespace App\Http\Controllers\Api;

use App\Http\Response\ResponseContext;
use App\Services\Interfaces\ServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;

class ParserConfigController extends ApiController
{
    public function __construct(
        ResponseContext $context,
        ?string $resourceClass,
        ?ServiceInterface $service = null,
    ) {
        parent::__construct($context, $service, $resourceClass);
    }

    public function __invoke(): JsonResponse
    {
        return $this->toJson([
            'x_requested_with' => Config::get('app.t_price_checker.auth.x_requested_with'),
            'price_checker_id' => Config::get('app.t_price_checker.auth.price_checker_id'),
        ]);
    }
}
