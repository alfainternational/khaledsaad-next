<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * متجر الحزم الرقمية. Separate from `orders`/`payments` on purpose: those rows require a plan and a workspace and
 * settle into a subscription, while a pack is bought once by a person and settles into a right to download.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('summary', 300);
            $table->longText('description');
            $table->json('includes')->nullable();
            $table->unsignedInteger('price'); // minor units
            $table->string('currency', 3)->default('USD');
            $table->string('status')->default('draft'); // draft | published | archived
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'position']);
        });

        Schema::create('store_product_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('path')->unique();
            $table->string('mime');
            $table->unsignedBigInteger('bytes');
            $table->timestamps();
        });

        Schema::create('store_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            // The financial record outlives the account and the product.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('store_product_id')->constrained()->restrictOnDelete();
            $table->string('product_title');
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->string('status')->default('pending'); // pending | paid | cancelled | refunded
            $table->string('provider_checkout_id')->nullable()->unique();
            $table->string('provider_capture_id')->nullable()->unique();
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'store_product_id', 'status']);
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_product_files');
        Schema::dropIfExists('store_products');
    }
};
