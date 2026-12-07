<?php

namespace App\Models;

use App\Http\Resources\SourceProducts\SourceProductResource;
use App\Http\Resources\SourceProducts\SourceProductsResourceCollection;
use Database\Factories\SourceProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Attributes\UseResourceCollection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property string $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $source_product_type_id
 * @property int $user_created_id
 * @property int $on_sale_count
 * @property int|null $brand_id
 * @property-read \App\Models\Brand|null $brand
 * @property-read Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 * @property-read \App\Models\SourceProductType $sourceProductType
 * @property-read \App\Models\SourceProductUserData|null $sourceProductUserData
 * @property-read \App\Models\User $userCreated
 * @method static \Database\Factories\SourceProductFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereBrandId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereOnSaleCount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereSourceProductTypeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SourceProduct whereUserCreatedId($value)
 * @mixin \Eloquent
 */
#[UseResource(SourceProductResource::class)]
#[UseResourceCollection(SourceProductsResourceCollection::class)]
class SourceProduct extends Model
{
    /** @use HasFactory<SourceProductFactory> */
    use HasFactory;

    public const string TABLE_NAME = 'source_products';

    public const string PARAM_ID = 'id';

    public const string PARAM_TITLE = 'title';

    public const string PARAM_SOURCE_PRODUCT_TYPE = 'source_product_type';

    public const string PARAM_ON_SALE_COUNT = 'on_sale_count';

    public const string PARAM_USER_CREATED = 'user_created';

    public const string PARAM_BRAND = 'brand';

    public const string PARAM_MODEL_USER_CREATED = 'userCreated';

    public const string PARAM_SOURCE_PRODUCT_TYPE_ID = 'source_product_type_id';

    public const string PARAM_USER_CREATED_ID = 'user_created_id';

    public const string PARAM_BRAND_ID = 'brand_id';

    public const string PARAM_SOURCE_PRODUCT_USER_DATA = 'source_product_user_data';

    protected $table = self::TABLE_NAME;

    protected $hidden = [
        SourceProduct::PARAM_SOURCE_PRODUCT_TYPE_ID,
        SourceProduct::PARAM_USER_CREATED_ID,
        SourceProduct::PARAM_BRAND_ID,
    ];

    protected $with = [
        'sourceProductType',
        'userCreated',
        'sourceProductUserData',
        'brand',
    ];

    protected $fillable = [
        self::PARAM_TITLE,
        self::PARAM_SOURCE_PRODUCT_TYPE_ID,
        self::PARAM_USER_CREATED_ID,
        self::PARAM_ON_SALE_COUNT,
        self::PARAM_BRAND_ID,
    ];

    public function sourceProductType(): BelongsTo
    {
        return $this->belongsTo(SourceProductType::class, self::PARAM_SOURCE_PRODUCT_TYPE_ID);
    }

    public function userCreated(): BelongsTo
    {
        return $this->belongsTo(User::class, self::PARAM_USER_CREATED_ID);
    }

    public function products(): MorphMany
    {
        return $this->morphMany(Product::class, Product::PARAM_SOURCE);
    }

    public function sourceProductUserData(): HasOne
    {
        return $this->hasOne(SourceProductUserData::class, SourceProductUserData::PARAM_SOURCE_PRODUCT_ID, self::PARAM_ID)
            ->where([
                SourceProductUserData::PARAM_USER_ID => Auth::id() ?? null,
            ]);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }
}
