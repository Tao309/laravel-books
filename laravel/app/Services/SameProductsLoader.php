<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Product;
use App\Models\SourceProduct;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class SameProductsLoader
{
    /**
     * @var Collection<int, Product>
     */
    private Collection $products;

    public function load(Collection|SupportCollection|Product $products): void
    {
        if ($products instanceof Product) {
            $products = new Collection([$products]);
        } elseif (! $products instanceof Collection) {
            // Support Collection -> Eloquent: сохраняем элементы, получаем
            // предсказуемое поведение where/pluck и честный тип свойства
            $products = new Collection($products->all());
        }

        if ($products->isEmpty()) {
            return;
        }

        $this->products = $products;

        $bookIds = $products
            ->where(Product::PARAM_SOURCE_TYPE, Book::class)
            ->pluck(Product::PARAM_SOURCE_ID)
            ->unique()
            ->values()
            ->all();

        $sourceProductIds = $products
            ->where(Product::PARAM_SOURCE_TYPE, SourceProduct::class)
            ->pluck(Product::PARAM_SOURCE_ID)
            ->unique()
            ->values()
            ->all();

        $this->loadByBookIds($bookIds);
        $this->loadBySourceProductIds($sourceProductIds);
    }

    private function loadByBookIds(array $bookIds = []): void
    {
        $this->loadBySourceIds(Book::class, $bookIds);
    }

    private function loadBySourceProductIds(array $sourceProductIds = []): void
    {
        $this->loadBySourceIds(SourceProduct::class, $sourceProductIds);
    }

    private function loadBySourceIds(string $sourceType, array $sourceIds = []): void
    {
        if ($sourceIds === []) {
            return;
        }

        $sameProductsQuery = Product::query()
            ->withoutEagerLoads()
            ->where(Product::PARAM_SOURCE_TYPE, $sourceType)
            ->whereIn(Product::PARAM_SOURCE_ID, $sourceIds)
            ->orderBy(Product::PARAM_MIN_PRICE_DATE)
            ->select([
                Product::PARAM_ID,
                Product::PARAM_TITLE,
                Product::PARAM_SHOP_PRODUCT_ID,
                Product::PARAM_SOURCE_TYPE,
                Product::PARAM_SOURCE_ID,
                Product::PARAM_SHOP_ID,
                Product::PARAM_MIN_PRICE,
                Product::PARAM_MIN_PRICE_DATE,
            ])
            ->with([Product::PARAM_SHOP, 'productUserData'])
            ->get()
            ->groupBy(Product::PARAM_SOURCE_ID);

        foreach ($this->products as $product) {
            if ($product->source_type !== $sourceType) {
                continue;
            }

            $currentSameProducts = $sameProductsQuery
                ->get($product->source_id, new Collection)
                ->reject(fn (Product $sameProduct) => $sameProduct->is($product))
                ->sortBy([
                    fn (Product $a, Product $b) => ($a->shop_id === $product->shop_id ? 0 : 1)
                        <=> ($b->shop_id === $product->shop_id ? 0 : 1),
                    fn (Product $a, Product $b) => $a->min_price <=> $b->min_price,
                ])
                ->values();

            $product->setRelation(Product::PARAM_MODEL_SAME_PRODUCTS, $currentSameProducts);
        }
    }
}
