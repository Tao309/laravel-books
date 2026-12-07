<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class ParsedProductDto
{
    public function __construct(
        public string $productId,
        public string $title,
        public int $price,
        public ?string $image,
        public ?string $url,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            productId: $data['product_id'],
            title: $data['title'],
            price: $data['price'],
            image: $data['image'] ?? null,
            url: $data['url'] ?? null,
        );
    }
}
