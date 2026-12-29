<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wishlists, reviews, promotions and visit statistics of the public site. No existing table is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reviewable');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'reviewable_type', 'reviewable_id']);
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            // sale: lowers the price of products; bundle: products bought together; coupon: code for the whole order
            $table->string('kind', 20);
            $table->string('code', 40)->nullable()->unique();
            $table->string('discount_type', 10);
            $table->decimal('value', 10, 2);
            $table->decimal('min_spend', 10, 2)->nullable();
            $table->boolean('first_order_only')->default(false);
            $table->unsignedInteger('min_orders')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('promotion_product', function (Blueprint $table) {
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['promotion_id', 'product_id']);
        });

        Schema::create('promotion_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            // Hash of the session: tells visits apart without saying who the visitor is.
            $table->string('visit', 64);
            $table->nullableMorphs('subject');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['name', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['site_events', 'promotion_redemptions', 'promotion_product', 'promotions', 'reviews', 'wishlists'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
