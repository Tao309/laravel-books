<?php

namespace App\Http\Requests\Products;

use App\Http\Requests\RequestInterface;
use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ProductByShopProductIdRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            Product::PARAM_SHOP_PRODUCT_ID => [
                RequestInterface::RULE_REQUIRED,
                function (string $attribute, mixed $value, Closure $fail) {
                    if (
                        ! is_string($value) && ! is_int($value)
                    ) {
                        $fail("Поле {$attribute} должно быть строкой или целым числом.");
                    }
                },
                RequestInterface::RULE_MIN . ':3',
            ],
        ];
    }

    public function validationData(): array
    {
        return [
            Product::PARAM_SHOP_PRODUCT_ID => $this->route(Product::PARAM_SHOP_PRODUCT_ID),
        ];
    }
}
