<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('needs_invoice')->default(false)->index()->after('tax_mode');
            $table->string('invoice_request_status', 30)->nullable()->index()->after('needs_invoice');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['needs_invoice', 'invoice_request_status']);
        });
    }
};
