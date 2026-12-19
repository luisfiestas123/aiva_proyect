<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('
            ALTER TABLE `orders`
                ADD COLUMN `customer_id` BIGINT UNSIGNED NULL AFTER `tenant_id`,
                ADD KEY `orders_tenant_id_customer_id_index`
                    (`tenant_id`, `customer_id`),
                ADD CONSTRAINT `orders_tenant_customer_foreign`
                    FOREIGN KEY (`tenant_id`, `customer_id`)
                    REFERENCES `customers` (`tenant_id`, `id`)
                    ON DELETE RESTRICT
                    ON UPDATE RESTRICT
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('
            ALTER TABLE `orders`
                DROP FOREIGN KEY `orders_tenant_customer_foreign`,
                DROP INDEX `orders_tenant_id_customer_id_index`,
                DROP COLUMN `customer_id`
        ');
    }
};
