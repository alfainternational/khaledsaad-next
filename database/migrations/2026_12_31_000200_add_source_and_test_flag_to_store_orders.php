<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_orders', function (Blueprint $table): void {
            $table->string('source', 60)->nullable(); // where the visit came from: utm_source or the referring site
            $table->boolean('is_test')->default(false); // PayPal sandbox: never counted as money
        });
    }

    public function down(): void
    {
        Schema::table('store_orders', fn (Blueprint $table) => $table->dropColumn(['source', 'is_test']));
    }
};
