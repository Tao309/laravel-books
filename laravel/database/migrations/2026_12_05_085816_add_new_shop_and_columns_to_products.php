<?php

use App\Enums\ShopType;
use App\Models\Product;
use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->text(Product::PARAM_IMAGE)->nullable();
            $table->text(Product::PARAM_URL)->nullable();

            $table->timestampTz(Model::UPDATED_AT)->useCurrent()->useCurrentOnUpdate()->change();
            $table->timestampTz(Model::CREATED_AT)->useCurrent()->change();
        });

        Schema::table(Shop::TABLE_NAME, function (Blueprint $table) {
            $table->renameColumn('type', 'code');
        });

        DB::table(Shop::TABLE_NAME)->insert([
            Shop::PARAM_CODE => ShopType::Libhammer->value,
            Shop::PARAM_DOMAIN => 'libhammer.ru',
            Shop::PARAM_URL => 'https://libhammer.ru',
            Model::UPDATED_AT => Carbon::now(),
            Model::CREATED_AT => Carbon::now(),
        ]);
    }

    public function down(): void
    {
        DB::table(Shop::TABLE_NAME)
            ->where(Shop::PARAM_CODE, ShopType::Libhammer->value)
            ->delete();

        Schema::table(Shop::TABLE_NAME, function (Blueprint $table) {
            $table->renameColumn('code', 'type');
        });

        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->dropColumn(Product::PARAM_IMAGE);
            $table->dropColumn(Product::PARAM_URL);
        });
    }
};
