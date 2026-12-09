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
            if (!Schema::hasColumn('orders', 'is_devis')) {
                $table->boolean('is_devis')->default(false)->after('order_number')->index();
            }
            if (!Schema::hasColumn('orders', 'devis_document_type')) {
                $table->string('devis_document_type', 20)->default('order')->after('is_devis')->index();
            }
            if (!Schema::hasColumn('orders', 'customer_company')) {
                $table->string('customer_company', 255)->nullable()->after('customer_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['customer_company', 'devis_document_type', 'is_devis'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
