<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ShopType;

class SaveParsedProductsDto extends AbstractDTO
{
    public function __construct(
        public ShopType $shop,
        public array $products,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            shop: ShopType::from($data['shop']),
            products: array_map(
                static fn (array $product) => ParsedProductDto::fromArray($product),
                $data['products'],
            ),
        );
    }

    public function getEntityData(): array
    {
        return [];
    }

    public function getRelationsData(): array
    {
        return [];
    }
}
