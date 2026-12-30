<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** الخدمات المدفوعة: a service is bought like a pack, then needs a brief from the buyer and a delivery from us. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', function (Blueprint $table): void {
            $table->string('type')->default('pack'); // pack | service
            $table->unsignedSmallInteger('delivery_days')->nullable(); // working days, counted from the brief
            $table->unsignedSmallInteger('max_open')->nullable(); // paid but undelivered orders accepted at once
            $table->json('questions')->nullable();
        });

        Schema::table('store_orders', function (Blueprint $table): void {
            $table->string('type')->default('pack');
            $table->unsignedSmallInteger('delivery_days')->nullable();
            $table->text('brief')->nullable(); // encrypted
            $table->timestamp('brief_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('delivery_note')->nullable();
            $table->index(['type', 'status', 'delivered_at']);
        });

        Schema::create('store_order_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_order_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('path')->unique();
            $table->string('mime');
            $table->unsignedBigInteger('bytes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_order_files');
        Schema::table('store_orders', function (Blueprint $table): void {
            $table->dropIndex(['type', 'status', 'delivered_at']);
            $table->dropColumn(['type', 'delivery_days', 'brief', 'brief_at', 'due_at', 'delivered_at', 'delivery_note']);
        });
        Schema::table('store_products', function (Blueprint $table): void {
            $table->dropColumn(['type', 'delivery_days', 'max_open', 'questions']);
        });
    }
};
