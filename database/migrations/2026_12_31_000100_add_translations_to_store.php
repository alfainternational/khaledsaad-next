<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', fn (Blueprint $table) => $table->json('translations')->nullable()); // {"en": {title, summary, ...}}
        Schema::table('store_orders', fn (Blueprint $table) => $table->string('locale', 5)->default('ar')); // the buyer's language, for mail
    }

    public function down(): void
    {
        Schema::table('store_products', fn (Blueprint $table) => $table->dropColumn('translations'));
        Schema::table('store_orders', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
