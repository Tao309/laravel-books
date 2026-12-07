<?php

use App\Models\ProductPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ProductPrice::TABLE_NAME, function (Blueprint $table) {
            $table->integer(ProductPrice::PARAM_PRICE)->change();
        });
    }

    public function down(): void
    {
        Schema::table(ProductPrice::TABLE_NAME, function (Blueprint $table) {
            $table->integer(ProductPrice::PARAM_PRICE)->default(true)->change();
        });
    }
};
