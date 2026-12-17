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
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('pending','en_traitement','en_demande','reserved','processing','ready','shipped','delivered','cancelled','retour') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'retour_reason')) {
                $table->text('retour_reason')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('orders', 'retour_at')) {
                $table->timestamp('retour_at')->nullable()->after('retour_reason');
            }
            if (!Schema::hasColumn('orders', 'retour_by')) {
                $table->foreignId('retour_by')->nullable()->after('retour_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'retour_by')) {
                $table->dropConstrainedForeignId('retour_by');
            }
            if (Schema::hasColumn('orders', 'retour_at')) {
                $table->dropColumn('retour_at');
            }
            if (Schema::hasColumn('orders', 'retour_reason')) {
                $table->dropColumn('retour_reason');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::table('orders')->where('status', 'retour')->update(['status' => 'cancelled']);
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('pending','en_traitement','en_demande','reserved','processing','ready','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending'");
        }
    }
};
