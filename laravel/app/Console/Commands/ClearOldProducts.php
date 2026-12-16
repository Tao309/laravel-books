<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ClearOldProducts extends Command
{
    protected $signature = 'products:clear-old {--months=12 : Количество месяцев}';

    protected $description = 'Удаление товаров, давно не обновлявшихся';

    public function handle(): int
    {
        $months = (int) $this->option('months');

        if ($months < 1) {
            $this->error('Количество месяцев должно быть больше нуля.');

            return self::FAILURE;
        }

        $deleted = DB::table(Product::TABLE_NAME)
            ->where(Model::UPDATED_AT, '<', now()->subMonths($months))
            ->delete();

        $this->info("Удалено старых товаров: {$deleted}.");

        return self::SUCCESS;
    }
}
