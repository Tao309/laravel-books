<?php

namespace App\Repositories;

use App\CQRS\Queries\GetCollectionQueryInterface;
use App\DTOs\DtoInterface;
use App\DTOs\ProductDTO;
use App\DTOs\ProductUserDataDTO;
use App\Enums\ProductFlag;
use App\Http\QueryFilters\ProductQueryFilter;
use App\Models\Book;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\ProductUserData;
use App\Models\SourceProduct;
use App\Repositories\Interfaces\RepositoryInterface;
use App\Services\DateService;
use App\Services\SameProductsLoader;
use App\Services\SessionShopService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductRepository implements RepositoryInterface
{
    private const RELATIONS = [
        Product::PARAM_SOURCE,
        Product::PARAM_CITY,
        'productUserData',
    ];

    public function __construct(
        private readonly SameProductsLoader $sameProductsLoader,
        private readonly ProductPriceRepository $ppRepository,
        private readonly ProductStockRepository $psRepository,
        private readonly ProductUserDataRepository $pudRepo,
        private readonly ProductQueryFilter $queryFilter,
    ) {}

    /**
     * @param  ProductDTO  $dto
     */
    public function create(DtoInterface $dto): Product
    {
        $relationData = $dto->getRelationsData();

        $id = DB::transaction(function () use ($dto, $relationData): int {
            $userId = Auth::id();

            $entity = $this->findByShopProductId($dto->shopProductId);
            $isExists = (bool) $entity;

            if (! $entity) {
                $entity = Product::newModelInstance($dto->getEntityData());
            }

            $this->setSourceToModel($entity, $relationData);

            $entity->shop()->associate(Arr::get($relationData, Product::PARAM_SHOP));

            if (Arr::has($relationData, Product::PARAM_CITY)) {
                $entity->city()->associate(Arr::get($relationData, Product::PARAM_CITY));
            }

            $entity->userCreated()->associate($userId);
            $this->setMinPrice($entity, $dto);

            $entity->save();

            $pudDTO = ProductUserDataDTO::fromArray([
                ProductUserData::PARAM_PRODUCT_ID => $entity->id,
                ...Arr::get($relationData, Product::PARAM_PRODUCT_USER_DATA, []),
            ]);

            if ($isExists) {
                $this->pudRepo->update($entity->id, $pudDTO);
            } else {
                $this->pudRepo->create($entity->id, $pudDTO);
            }

            $this->savePrices($entity, $dto);
            $this->saveStocks($entity, $dto);

            return $entity->id;
        });

        $entity = $this->query()->findOrFail($id);

        $this->sameProductsLoader->load($entity);

        return $entity;
    }

    public function get(int $id): Product
    {
        $product = $this->query()->where([
            Product::PARAM_ID => $id,
            Product::PARAM_SHOP_ID => SessionShopService::getShopId(),
        ])->first();

        if (! $product) {
            throw new ModelNotFoundException("Product by id = {$id} not found");
        }

        $this->sameProductsLoader->load($product);

        return $product;
    }

    public function getAll(GetCollectionQueryInterface $query): Collection
    {
        $products = $this->queryFilter->apply(
            $this->query(),
            $query->getDTO()
        )->get();

        $this->sameProductsLoader->load($products);

        return $products;
    }

    public function getAllPaginate(GetCollectionQueryInterface $query): LengthAwarePaginator
    {
        $paginator = $this->queryFilter->apply(
            $this->query(),
            $query->getDTO()
        )->paginate();

        /** @var Collection<int, Product> $products */
        $products = $paginator->getCollection();

        $this->sameProductsLoader->load($products);

        return $paginator;
    }

    /**
     * @param  ProductDTO  $dto
     */
    public function update(int $id, DtoInterface $dto): Product
    {
        $entity = Product::findOrFail($id);
        $relationData = $dto->getRelationsData();

        $id = DB::transaction(function () use ($entity, $dto, $relationData): int {
            $currentMinPrice = $entity->min_price;
            $this->setSourceToModel($entity, $relationData);

            if (Arr::has($relationData, Product::PARAM_SHOP)) {
                $entity->shop()->associate(Arr::get($relationData, Product::PARAM_SHOP));
            }

            if (Arr::has($relationData, Product::PARAM_CITY)) {
                $entity->city()->associate(Arr::get($relationData, Product::PARAM_CITY));
            }

            $this->setMinPrice($entity, $dto);

            $entity->update($dto->getEntityData());

            $pudData = Arr::get($relationData, Product::PARAM_PRODUCT_USER_DATA, []);

            if (ProductFlag::SaveProductUserData->isEnabled($dto->flags)) {
                $this->pudRepo->update(
                    $entity->id,
                    ProductUserDataDTO::fromArray([
                        ProductUserData::PARAM_PRODUCT_ID => $entity->id,
                        ...$pudData,
                    ])
                );
            }

            $this->savePrices($entity, $dto, $currentMinPrice);
            $this->saveStocks($entity, $dto);

            return $entity->id;
        });

        $product = $this->query()->findOrFail($id);

        $this->sameProductsLoader->load($product);

        return $product;
    }

    public function delete(int $id): bool
    {
        $entity = $this->query()->withoutEagerLoads()->findOrFail($id);

        return $entity->delete();
    }

    public function findByShopProductId(string|int $shopProductId): ?Product
    {
        return $this->query()->where([
            Product::PARAM_SHOP_ID => SessionShopService::getShopId(),
            Product::PARAM_SHOP_PRODUCT_ID => $shopProductId,
        ])->first();
    }

    /**
     * @return Builder<Product>
     */
    private function query(): Builder
    {
        return Product::query()
            ->with(self::RELATIONS)
            ->withLatestPrices(Auth::id())
            ->withLatestStocks(Auth::id());
    }

    private function setMinPrice(Product $entity, ProductDTO $dto): void
    {
        if (empty($dto->prices)) {
            return;
        }

        $minPriceData = array_reduce(
            $dto->prices,
            fn ($min, $item) => $min === null || $item[ProductPrice::PARAM_PRICE] < $min[ProductPrice::PARAM_PRICE]
                ? $item
                : $min,
        );

        if (
            $entity->min_price !== null &&
            $entity->min_price <= $minPriceData[ProductPrice::PARAM_PRICE]
        ) {
            return;
        }

        $entity->min_price = $minPriceData[ProductPrice::PARAM_PRICE];
        $entity->min_price_date = DateService::createFromDate($minPriceData[ProductPrice::PARAM_DATE]);
    }

    private function setSourceToModel(Product $entity, array $data): void
    {
        $sourceType = $sourceId = null;

        if (! empty($data[Product::PARAM_BOOK])) {
            $sourceType = Book::class;
            $sourceId = $data[Product::PARAM_BOOK];
        } elseif (! empty($data[Product::PARAM_SOURCE_PRODUCT])) {
            $sourceType = SourceProduct::class;
            $sourceId = $data[Product::PARAM_SOURCE_PRODUCT];
        }

        if (empty($sourceId) || empty($sourceType)) {
            return;
        }

        $entity->source_type = $sourceType;
        $entity->source_id = $sourceId;
    }

    /**
     * @param  ProductDTO  $dto
     */
    private function savePrices(Product $product, DtoInterface $dto, ?int $currentMinPrice = null): void
    {
        if (! ProductFlag::SavePrices->isEnabled($dto->flags)) {
            return;
        }

        $dtoPrices = $dto->prices;

        if ($currentMinPrice !== null && $currentMinPrice > 0) {
            usort(
                $dtoPrices,
                fn (array $a, array $b) => $b[ProductPrice::PARAM_DATE] <=> $a[ProductPrice::PARAM_DATE]
            );

            $latestPrice = reset($dtoPrices) ?: null;

            if ($currentMinPrice && $latestPrice && $latestPrice[ProductPrice::PARAM_PRICE] >= $currentMinPrice) {
                return;
            }
        }

        $this->ppRepository->massSave(
            $product->id,
            $dtoPrices
        );
    }

    /**
     * @param  ProductDTO  $dto
     */
    private function saveStocks(Product $product, DtoInterface $dto): void
    {
        if (! ProductFlag::SaveStocks->isEnabled($dto->flags)) {
            return;
        }

        $dtoStocks = $dto->stocks;

        if ($product->stocks->count()) {
            usort(
                $dtoStocks,
                fn (array $a, array $b) => $b[ProductStock::PARAM_DATE] <=> $a[ProductStock::PARAM_DATE]
            );

            $lastStock = reset($dtoStocks) ?: null;
            $productLastStock = $product->lastStock();

            $lastStockDate = DateService::createFromDate($lastStock[ProductStock::PARAM_DATE]);
            $productLastStockDate = $productLastStock->date->format('Y-m-d H:i:s');

            $isLastStockEqualsQty = $lastStock && $productLastStock
                && $productLastStockDate === $lastStockDate
                && $productLastStock->qty === $lastStock[ProductStock::PARAM_QTY];

            if ($isLastStockEqualsQty) {
                return;
            }
        }

        $this->psRepository->massSave(
            $product->id,
            $dto->stocks
        );
    }
}
