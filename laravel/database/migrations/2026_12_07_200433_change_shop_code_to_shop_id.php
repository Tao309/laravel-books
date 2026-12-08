<?php

use App\Enums\ShopType;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $wbShopId = DB::table(Shop::TABLE_NAME)
            ->where(Shop::PARAM_CODE, ShopType::Wildberries->value)
            ->value(Shop::PARAM_ID);

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->dropForeign([Product::PARAM_SHOP_ID]);
            $table->dropIndex('products_shop_product_code_shop_id_idx');
            $table->dropIndex('products_shop_product_id_shop_id_idx');
            $table->dropUnique([Product::PARAM_SHOP_PRODUCT_ID, Product::PARAM_SHOP_ID]);

            $table->string('shop_product_id_old', 30)->nullable();
        });

        DB::statement(
            'UPDATE products SET shop_product_id_old = shop_product_id WHERE shop_id = ?',
            [$wbShopId]
        );

        DB::statement(
            'UPDATE products SET shop_product_id = shop_product_code WHERE shop_id = ?',
            [$wbShopId]
        );

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->foreign(Product::PARAM_SHOP_ID)
                ->references(Shop::PARAM_ID)
                ->on(Shop::TABLE_NAME);
        });

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->dropColumn(Product::PARAM_SHOP_PRODUCT_CODE);

            $table->unique([Product::PARAM_SHOP_ID, Product::PARAM_SHOP_PRODUCT_ID]);
        });
    }

    public function down(): void
    {
        $wbShopId = DB::table(Shop::TABLE_NAME)
            ->where(Shop::PARAM_CODE, ShopType::Wildberries->value)
            ->value(Shop::PARAM_ID);

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->string(Product::PARAM_SHOP_PRODUCT_CODE, 30)->nullable();

            $table->index(
                [Product::PARAM_SHOP_ID, Product::PARAM_SHOP_PRODUCT_CODE],
                'products_shop_product_code_shop_id_idx'
            );
        });

        DB::statement(
            'UPDATE products SET shop_product_code = shop_product_id WHERE shop_id = ?',
            [$wbShopId]
        );

        DB::statement(
            'UPDATE products SET shop_product_id = shop_product_id_old WHERE shop_id = ?',
            [$wbShopId]
        );

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->dropColumn('shop_product_id_old');
        });
    }
};
