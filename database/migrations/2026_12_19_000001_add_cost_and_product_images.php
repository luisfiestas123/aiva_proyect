<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unificación de catálogo (AIVA):
 *  - products.cost: costo unitario para contabilidad / márgenes (módulo Intelligence).
 *  - product_images: galería de imágenes por producto (varias por producto),
 *    emparejables por SKU en importación o cargadas manualmente en la ficha.
 *
 * Aditiva e idempotente: segura de correr varias veces y en cualquier estado del esquema.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'cost')) {
            Schema::table('products', function (Blueprint $table) {
                // Nullable a propósito: ausencia de costo != 0 (no contaminar márgenes).
                $table->decimal('cost', 10, 2)->nullable()->after('base_price');
            });
        }

        if (!Schema::hasTable('product_images')) {
            Schema::create('product_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('image_path', 500);
                $table->boolean('is_primary')->default(false);
                $table->unsignedInteger('position')->default(0);
                $table->string('source', 30)->default('MANUAL'); // MANUAL, IMPORT_SKU
                $table->timestamps();

                $table->index(['tenant_id', 'product_id']);
                $table->index(['tenant_id', 'product_id', 'is_primary']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_images')) {
            Schema::dropIfExists('product_images');
        }
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'cost')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('cost');
            });
        }
    }
};
