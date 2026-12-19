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
            ALTER TABLE `customers`
            ADD UNIQUE KEY `customers_tenant_id_id_unique`
            (`tenant_id`, `id`)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('
            ALTER TABLE `customers`
            DROP INDEX `customers_tenant_id_id_unique`
        ');
    }
};
