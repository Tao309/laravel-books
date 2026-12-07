<?php

namespace App\Http\Requests\Products;

use App\Http\Requests\RequestInterface;
use Illuminate\Foundation\Http\FormRequest;

class ProductPriceHistoryRequest extends FormRequest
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
            'productIds' => [
                RequestInterface::RULE_REQUIRED,
                RequestInterface::RULE_ARRAY,
                RequestInterface::RULE_MIN . ':1',
            ],
            'productIds.*' => [
                RequestInterface::RULE_REQUIRED,
                RequestInterface::RULE_STRING,
            ],
        ];
    }
}
