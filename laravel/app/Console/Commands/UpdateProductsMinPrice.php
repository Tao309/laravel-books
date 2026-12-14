<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UpdateProductsMinPrice extends Command
{
    protected $signature = 'products:update-min-price {--id= : ID товара}';

    protected $description = 'Обновление минимальной цены и даты её появления у товаров';

    private const int BATCH_SIZE = 500;

    public function handle(): int
    {
        $updated = 0;
        $id = $this->option('id');

        $query = DB::table(Product::TABLE_NAME)
            ->select(Product::PARAM_ID)
            ->where(function ($query) {
                $query
                    ->whereNull(Product::PARAM_MIN_PRICE)
                    ->orWhereNull(Product::PARAM_MIN_PRICE_DATE);
            });

        if ($id !== null) {
            $query->where(Product::PARAM_ID, $id);
        }

        $query->chunkById(self::BATCH_SIZE, function ($products) use (&$updated) {
            $productIds = $products->pluck(Product::PARAM_ID)->all();

            // Находим минимальную цену каждого товара.
            $minPriceQuery = DB::table(ProductPrice::TABLE_NAME)
                ->select(ProductPrice::PARAM_PRODUCT_ID)
                ->selectRaw(sprintf('MIN(%s) AS price', ProductPrice::PARAM_PRICE))
                ->whereIn(ProductPrice::PARAM_PRODUCT_ID, $productIds)
                ->groupBy(ProductPrice::PARAM_PRODUCT_ID);

            // Находим самую раннюю дату минимальной цены.
            $minPrices = DB::table(sprintf('%s as pp', ProductPrice::TABLE_NAME))
                ->joinSub($minPriceQuery, 'mp', function ($join) {
                    $join
                        ->on('mp.' . ProductPrice::PARAM_PRODUCT_ID, '=', 'pp.' . ProductPrice::PARAM_PRODUCT_ID)
                        ->on('mp.' . ProductPrice::PARAM_PRICE, '=', 'pp.' . ProductPrice::PARAM_PRICE);
                })
                ->select([
                    'pp.' . ProductPrice::PARAM_PRODUCT_ID,
                    'mp.' . ProductPrice::PARAM_PRICE,
                ])
                ->selectRaw(sprintf('MIN(pp.%s) AS price_date', ProductPrice::PARAM_DATE))
                ->groupBy('pp.' . ProductPrice::PARAM_PRODUCT_ID, 'mp.' . ProductPrice::PARAM_PRICE)
                ->get();

            if ($minPrices->isEmpty()) {
                return;
            }

            $updated += $this->updateMinPrices($minPrices);
        });

        $this->info("Обновлено товаров: {$updated}");

        return self::SUCCESS;
    }

    private function updateMinPrices(Collection $prices): int
    {
        $selects = [];
        $bindings = [];

        foreach ($prices as $item) {
            $selects[] = '
                SELECT ? AS product_id, ? AS price, ? AS price_date
            ';

            $bindings[] = $item->product_id;
            $bindings[] = $item->price;
            $bindings[] = $item->price_date;
        }

        $incoming = implode(' UNION ALL ', $selects);

        $sql = "
            UPDATE products p
            JOIN ({$incoming}) AS incoming
                ON incoming.product_id = p.id
            SET
                p.min_price = incoming.price,
                p.min_price_date = incoming.price_date
            WHERE
                p.min_price IS NULL
                OR p.min_price_date IS NULL
        ";

        return DB::update($sql, $bindings);
    }
}
