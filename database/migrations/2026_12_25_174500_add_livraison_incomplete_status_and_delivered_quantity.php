<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('pending','en_traitement','en_demande','reserved','processing','ready','shipped','delivered','livraison_incomplete','cancelled','retour') NOT NULL DEFAULT 'pending'");
        }

        if (!Schema::hasColumn('order_items', 'delivered_quantity')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->unsignedInteger('delivered_quantity')->default(0)->after('quantity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'delivered_quantity')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('delivered_quantity');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE `orders` SET `status` = 'shipped' WHERE `status` = 'livraison_incomplete'");
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('pending','en_traitement','en_demande','reserved','processing','ready','shipped','delivered','cancelled','retour') NOT NULL DEFAULT 'pending'");
        }
    }
};
