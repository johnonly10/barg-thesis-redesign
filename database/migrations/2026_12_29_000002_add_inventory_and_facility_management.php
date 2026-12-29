<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock history, product codes and the facility details the admin panel manages.
 * Only adds a table and columns that may stay empty; nothing existing is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_attribute_values')->nullOnDelete();
            // see StockMovement::TYPES
            $table->string('type', 20);
            $table->integer('change');
            $table->integer('quantity_before');
            $table->integer('quantity_after');
            $table->string('reason')->nullable();
            $table->string('reference', 100)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'created_at']);
            $table->index(['product_id', 'created_at']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 60)->nullable()->unique();
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->string('location')->nullable();
            $table->text('amenities')->nullable();
            $table->string('operating_hours')->nullable();
            // available or maintenance
            $table->string('status', 20)->default('available');
            $table->string('status_note')->nullable();
        });

        $this->recordOpeningStock();
    }

    public function down(): void
    {
        Schema::table('facilities', fn (Blueprint $table) => $table->dropColumn(['location', 'amenities', 'operating_hours', 'status', 'status_note']));
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn('sku');
        });
        Schema::dropIfExists('stock_movements');
    }

    /** The history starts with the stock that is there today, so that later movements add up. */
    private function recordOpeningStock(): void
    {
        $row = fn ($productId, $variantId, $quantity) => [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'type' => 'opening',
            'change' => $quantity,
            'quantity_before' => 0,
            'quantity_after' => $quantity,
            'reason' => 'Stock on hand when the stock history started',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $variants = DB::table('product_attribute_values')->whereNull('deleted_at')->get(['id', 'product_id', 'quantity']);
        $products = DB::table('products')->whereNotIn('id', $variants->pluck('product_id')->unique())->get(['id', 'quantity']);

        $variants->map(fn ($variant) => $row($variant->product_id, $variant->id, (int) $variant->quantity))
            ->concat($products->map(fn ($product) => $row($product->id, null, (int) $product->quantity)))
            ->filter(fn (array $movement) => $movement['change'] !== 0)
            ->chunk(200)
            ->each(fn ($rows) => DB::table('stock_movements')->insert($rows->values()->all()));
    }
};
