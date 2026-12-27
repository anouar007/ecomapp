<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'invoice_request_type')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('invoice_request_type', 20)->nullable()->index()->after('needs_invoice');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'invoice_request_type')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('invoice_request_type');
            });
        }
    }
};
