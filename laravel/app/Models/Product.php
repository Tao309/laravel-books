<?php

namespace App\Models;

use App\Http\Resources\Products\ProductResource;
use App\Http\Resources\Products\ProductsResourceCollection;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Attributes\UseResourceCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property string $shop_product_id
 * @property string $title
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int $shop_id
 * @property int|null $city_id
 * @property int $user_created_id
 * @property string|null $image
 * @property string|null $url
 * @property int $is_parsed
 * @property string|null $shop_product_id_old
 * @property-read \App\Models\City|null $city
 * @property-read Collection<int, \App\Models\ProductPrice> $prices
 * @property-read int|null $prices_count
 * @property-read \App\Models\ProductUserData|null $productUserData
 * @property-read \App\Models\Shop $shop
 * @property-read Model|\Eloquent|null $source
 * @property-read Collection<int, \App\Models\ProductStock> $stocks
 * @property-read int|null $stocks_count
 * @property-read \App\Models\User $userCreated
 * @method static \Database\Factories\ProductFactory factory($count = null, $state = [])
 * @method static Builder<static>|Product newModelQuery()
 * @method static Builder<static>|Product newQuery()
 * @method static Builder<static>|Product query()
 * @method static Builder<static>|Product whereCityId($value)
 * @method static Builder<static>|Product whereCreatedAt($value)
 * @method static Builder<static>|Product whereId($value)
 * @method static Builder<static>|Product whereImage($value)
 * @method static Builder<static>|Product whereIsParsed($value)
 * @method static Builder<static>|Product whereShopId($value)
 * @method static Builder<static>|Product whereShopProductId($value)
 * @method static Builder<static>|Product whereShopProductIdOld($value)
 * @method static Builder<static>|Product whereSourceId($value)
 * @method static Builder<static>|Product whereSourceType($value)
 * @method static Builder<static>|Product whereTitle($value)
 * @method static Builder<static>|Product whereUpdatedAt($value)
 * @method static Builder<static>|Product whereUrl($value)
 * @method static Builder<static>|Product whereUserCreatedId($value)
 * @method static Builder<static>|Product withLatestPrices(?int $userId, int $limit = 20)
 * @method static Builder<static>|Product withLatestStocks(?int $userId, int $limit = 20)
 * @mixin \Eloquent
 */
#[UseResource(ProductResource::class)]
#[UseResourceCollection(ProductsResourceCollection::class)]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const string TABLE_NAME = 'products';

    public const string PARAM_ID = 'id';

    public const string PARAM_SHOP_PRODUCT_ID = 'shop_product_id';

    /**
     * Только для wb:
     * Ранее это поле shop_product_id_old было оригинальным shop_product_id.
     * Сейчас в shop_product_id находится то, что ранее было shop_product_code.
     */
    public const string PARAM_SHOP_PRODUCT_ID_OLD = 'shop_product_id_old';

    // Поле удалено, перешло в shop_product_id у wb.
    public const string PARAM_SHOP_PRODUCT_CODE = 'shop_product_code';

    public const string PARAM_TITLE = 'title';

    public const string PARAM_IMAGE = 'image';

    public const string PARAM_URL = 'url';

    public const string PARAM_IS_PARSED = 'is_parsed';

    /**
     * @property int|null $min_price
     */
    public const string PARAM_MIN_PRICE = 'min_price';

    public const string PARAM_LAST_QTY = 'last_qty';

    public const string PARAM_LAST_STOCK = 'last_stock';

    public const string PARAM_FLAGS = 'flags';

    // > morphs
    public const string PARAM_SOURCE = 'source';

    public const string PARAM_SOURCE_TYPE = self::PARAM_SOURCE . '_type';

    public const string PARAM_SOURCE_ID = self::PARAM_SOURCE . '_id';
    // < morphs

    // > relations
    public const string PARAM_BOOK = 'book';

    public const string PARAM_SOURCE_PRODUCT = 'source_product';

    public const string PARAM_SHOP = 'shop';

    public const string PARAM_SHOP_ID = 'shop_id';

    public const string PARAM_CITY = 'city';

    public const string PARAM_CITY_ID = 'city_id';

    public const string PARAM_USER_CREATED = 'user_created';

    public const string PARAM_MODEL_USER_CREATED = 'userCreated';

    public const string PARAM_USER_CREATED_ID = 'user_created_id';

    public const string PARAM_PRODUCT_USER_DATA = 'product_user_data';

    public const string PARAM_MODEL_PRODUCT_USER_DATA = 'productUserData';

    public const string PARAM_PRICES = 'prices';

    public const string PARAM_STOCKS = 'stocks';
    // < relations

    public const string PARAM_SAME_PRODUCTS = 'same_products';

    public const string PARAM_MODEL_SAME_PRODUCTS = 'sameProducts';

    protected $table = self::TABLE_NAME;

    protected $hidden = [
        self::PARAM_SHOP_ID,
        self::PARAM_CITY_ID,
        self::PARAM_USER_CREATED_ID,
    ];

    protected $with = [
        'shop',
        'userCreated',
    ];

    protected $fillable = [
        self::PARAM_SHOP_PRODUCT_ID,
        self::PARAM_TITLE,
        self::PARAM_SHOP_ID,
        self::PARAM_CITY_ID,
        self::PARAM_USER_CREATED_ID,
        self::PARAM_SOURCE_TYPE,
        self::PARAM_SOURCE_ID,
        self::PARAM_SHOP_PRODUCT_ID_OLD,
    ];

    protected function casts(): array
    {
        return [
            self::PARAM_MIN_PRICE => 'integer',
            self::PARAM_LAST_QTY => 'integer',
        ];
    }

    // Book, SourceProduct
    public function source(): MorphTo
    {
        return $this->morphTo(self::PARAM_SOURCE, self::PARAM_SOURCE_TYPE, self::PARAM_SOURCE_ID);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, self::PARAM_SHOP_ID);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, self::PARAM_CITY_ID);
    }

    public function userCreated(): BelongsTo
    {
        return $this->belongsTo(User::class, self::PARAM_USER_CREATED_ID);
    }

    public function productUserData(): HasOne
    {
        return $this->hasOne(ProductUserData::class, ProductUserData::PARAM_PRODUCT_ID, self::PARAM_ID)->where([
            ProductUserData::PARAM_USER_ID => Auth::id() ?? null,
        ]);
    }

    // Используйте >withLatestPrices() для query
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, ProductPrice::PARAM_PRODUCT_ID, self::PARAM_ID)
            ->orderByDesc(ProductPrice::PARAM_DATE);
    }

    public function scopeWithLatestPrices(Builder $query, ?int $userId, int $limit = 20): Builder
    {
        if ($userId === null) {
            return $query->with([
                'prices' => fn (HasMany $prices) => $prices->whereRaw('1 = 0'),
            ]);
        }

        return $query
            ->with([
                'prices' => fn (HasMany $q) => $q
                    ->where(ProductPrice::PARAM_USER_ID, $userId)
                    ->limit($limit),
            ])
            ->withMin(
                [
                    'prices as min_price' => fn (Builder $q) => $q->where(ProductPrice::PARAM_USER_ID, $userId),
                ],
                ProductPrice::PARAM_PRICE
            );
    }

    public function minPrice(): ?int
    {
        if (! $this->relationLoaded('prices')) {
            throw new \LogicException(
                'prices не загружены. Используйте Product::withLatestPrices($userId).'
            );
        }

        $min = $this->prices
            ->min(ProductPrice::PARAM_PRICE);

        return $min === null ? null : (float) $min;
    }

    // Используйте ->withLatestStocks() для query
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class, ProductStock::PARAM_PRODUCT_ID, self::PARAM_ID)
            ->orderByDesc(ProductStock::PARAM_DATE);
    }

    public function scopeWithLatestStocks(Builder $query, ?int $userId, int $limit = 20): Builder
    {
        if ($userId === null) {
            return $query->with([
                'stocks' => fn (HasMany $stocks) => $stocks->whereRaw('1 = 0'),
            ]);
        }

        return $query->with([
            'stocks' => fn (HasMany $q) => $q
                ->where(ProductStock::PARAM_USER_ID, $userId)
                ->limit($limit),
        ]);
    }

    public function lastStock(): ?ProductStock
    {
        if (! $this->relationLoaded('stocks')) {
            throw new \LogicException(
                'stocks не загружены. Используйте Product::withLatestStocks($userId).'
            );
        }

        return $this->stocks->first();
    }

    public function lastQty(): ?int
    {
        return $this->lastStock()?->qty;
    }

    public function getSameProducts(): Collection
    {
        return $this->getRelationValue(self::PARAM_MODEL_SAME_PRODUCTS) ?? new Collection;
    }
}
