<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** قائمة تسعير المنتجات: one row per product, private to the account that typed it. Results are computed, never stored. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('priced_products', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('inputs');
            $table->timestamps();
            $table->unique(['user_id', 'public_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('priced_products');
    }
};
