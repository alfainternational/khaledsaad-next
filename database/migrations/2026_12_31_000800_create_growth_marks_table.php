<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** خريطة النمو: what a member ticked as done. Visitors keep the same list in their own browser. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item', 120);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_marks');
    }
};
