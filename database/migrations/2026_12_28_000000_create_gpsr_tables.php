<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everything may be empty: shops import what they have, and the package reports the rest.
        Schema::create('gpsr_economic_operators', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('trade_name')->nullable();
            $table->text('postal_address')->nullable();
            $table->string('electronic_address', 2048)->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamps();
        });

        Schema::create('gpsr_product_safety', function (Blueprint $table) {
            $table->id();
            $table->morphs('product');
            $table->foreignId('manufacturer_id')->nullable()->constrained('gpsr_economic_operators')->restrictOnDelete();
            $table->foreignId('responsible_person_id')->nullable()->constrained('gpsr_economic_operators')->restrictOnDelete();
            $table->string('type')->nullable();
            $table->string('batch_number')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('identifier')->nullable();
            $table->string('picture_url', 2048)->nullable();
            $table->json('warnings')->nullable();
            $table->timestamps();
            $table->unique(['product_type', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gpsr_product_safety');
        Schema::dropIfExists('gpsr_economic_operators');
    }
};
