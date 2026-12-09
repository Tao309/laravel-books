<?php

declare(strict_types=1);

use App\Models\ProductPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ProductPrice::TABLE_NAME, function (Blueprint $table) {
            $table->index(
                [ProductPrice::PARAM_PRODUCT_ID, ProductPrice::PARAM_DATE],
                'prices_product_id_date_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table(ProductPrice::TABLE_NAME, function (Blueprint $table) {
            $table->dropIndex('prices_product_id_date_idx');
        });
    }
};
