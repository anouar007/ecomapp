<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'en_traitement_reason')) {
                $table->text('en_traitement_reason')->nullable()->after('status');
            }
            if (!Schema::hasColumn('orders', 'en_traitement_at')) {
                $table->timestamp('en_traitement_at')->nullable()->after('en_traitement_reason');
            }
            if (!Schema::hasColumn('orders', 'en_traitement_by')) {
                $table->foreignId('en_traitement_by')->nullable()->after('en_traitement_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'en_traitement_by')) {
                $table->dropForeign(['en_traitement_by']);
                $table->dropColumn('en_traitement_by');
            }
            if (Schema::hasColumn('orders', 'en_traitement_at')) {
                $table->dropColumn('en_traitement_at');
            }
            if (Schema::hasColumn('orders', 'en_traitement_reason')) {
                $table->dropColumn('en_traitement_reason');
            }
        });
    }
};
