<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class ParsedProductDto
{
    public function __construct(
        public string $productId,
        public int $price,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            productId: $data['product_id'],
            price: $data['price'],
        );
    }
}
