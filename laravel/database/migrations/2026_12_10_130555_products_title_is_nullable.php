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
            $table->string(Product::PARAM_TITLE)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table(Product::TABLE_NAME, function (Blueprint $table) {
            $table->string(Product::PARAM_TITLE)->nullable(false)->change();
        });
    }
};
