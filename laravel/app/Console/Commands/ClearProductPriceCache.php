<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ClearProductPriceCache extends Command
{
    protected $signature = 'cache:clear-product-prices';

    protected $description = 'Удаление устаревших файлов кэша цен товаров';

    private const int CACHE_TTL = 3 * 60 * 60;

    public function handle(): int
    {
        $disk = Storage::disk('local');

        $files = collect($disk->allFiles('product_prices_cache'))
            ->filter(fn (string $file) => str_ends_with($file, '.json'));

        $expiresAt = now()->timestamp - self::CACHE_TTL;
        $deleted = 0;

        foreach ($files as $file) {
            if (
                ! str_ends_with($file, '.json') ||
                $disk->lastModified($file) >= $expiresAt
            ) {
                continue;
            }

            if ($disk->delete($file)) {
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} expired cache files.");

        return self::SUCCESS;
    }
}
