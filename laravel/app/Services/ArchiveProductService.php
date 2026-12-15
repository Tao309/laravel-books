<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUserData;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\Auth;

readonly class ArchiveProductService
{
    public const string REQUIRE_TO_CREATE = 'require_to_create';

    public function __construct(
        private ProductRepository $productRepo,
    ) {}

    public function process(array $data): Product|bool
    {
        $product = $this->productRepo->findByShopProductId($data[Product::PARAM_SHOP_PRODUCT_ID]);

        if (! $product) {
            return false;
        }

        $isArchive = (bool) $data[ProductUserData::PARAM_IS_ARCHIVE];

        if (! $product->productUserData) {
            $product->productUserData()->create([
                ProductUserData::PARAM_PRODUCT_ID => $product->id,
                ProductUserData::PARAM_AVAILABLE => true,
                ProductUserData::PARAM_IS_ARCHIVE => $isArchive,
                ProductUserData::PARAM_USER_ID => Auth::id() ?? $product->user_created_id,
            ]);
        } else {
            $product->productUserData()->update([
                ProductUserData::PARAM_IS_ARCHIVE => $isArchive,
            ]);
        }

        return $product->load('productUserData');
    }
}
