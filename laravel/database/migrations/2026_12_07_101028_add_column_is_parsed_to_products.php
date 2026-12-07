<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->boolean(Product::PARAM_IS_PARSED)->default(false);
        });
    }

    public function down(): void
    {
        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->dropColumn(Product::PARAM_IS_PARSED);
        });
    }
};
