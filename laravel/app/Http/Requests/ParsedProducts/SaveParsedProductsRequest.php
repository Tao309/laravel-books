<?php

declare(strict_types=1);

namespace App\Http\Requests\ParsedProducts;

use App\DTOs\SaveParsedProductsDto;
use App\Enums\ShopType;
use App\Http\Requests\RequestInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveParsedProductsRequest extends FormRequest implements RequestInterface
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [];
    }

    public function rules(): array
    {
        return [
            'shop' => [
                RequestInterface::RULE_REQUIRED,
                Rule::enum(ShopType::class),
            ],
            'products' => [
                RequestInterface::RULE_REQUIRED,
                RequestInterface::RULE_ARRAY,
                'min:1',
            ],
            'products.*.product_id' => [
                RequestInterface::RULE_REQUIRED,
                RequestInterface::RULE_STRING,
            ],
            'products.*.price' => [
                RequestInterface::RULE_REQUIRED,
                RequestInterface::RULE_INTEGER,
            ],
        ];
    }

    public function toDTO(): SaveParsedProductsDto
    {
        return SaveParsedProductsDto::fromArray($this->validated());
    }
}
