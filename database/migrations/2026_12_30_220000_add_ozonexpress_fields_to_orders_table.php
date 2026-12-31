<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'ozon_tracking_number')) {
                $table->string('ozon_tracking_number')->nullable()->index()->after('delivery_type');
            }
            if (!Schema::hasColumn('orders', 'ozon_city_id')) {
                $table->string('ozon_city_id', 32)->nullable()->after('ozon_tracking_number');
            }
            if (!Schema::hasColumn('orders', 'ozon_city_name')) {
                $table->string('ozon_city_name')->nullable()->after('ozon_city_id');
            }
            if (!Schema::hasColumn('orders', 'ozon_status_code')) {
                $table->string('ozon_status_code', 64)->nullable()->after('ozon_city_name');
            }
            if (!Schema::hasColumn('orders', 'ozon_status_label')) {
                $table->string('ozon_status_label')->nullable()->after('ozon_status_code');
            }
            if (!Schema::hasColumn('orders', 'ozon_status_color')) {
                $table->string('ozon_status_color', 32)->nullable()->after('ozon_status_label');
            }
            if (!Schema::hasColumn('orders', 'ozon_delivery_note_ref')) {
                $table->string('ozon_delivery_note_ref', 64)->nullable()->after('ozon_status_color');
            }
            if (!Schema::hasColumn('orders', 'ozon_delivered_fee')) {
                $table->decimal('ozon_delivered_fee', 10, 2)->nullable()->after('ozon_delivery_note_ref');
            }
            if (!Schema::hasColumn('orders', 'ozon_returned_fee')) {
                $table->decimal('ozon_returned_fee', 10, 2)->nullable()->after('ozon_delivered_fee');
            }
            if (!Schema::hasColumn('orders', 'ozon_refused_fee')) {
                $table->decimal('ozon_refused_fee', 10, 2)->nullable()->after('ozon_returned_fee');
            }
            if (!Schema::hasColumn('orders', 'ozon_synced_at')) {
                $table->timestamp('ozon_synced_at')->nullable()->after('ozon_refused_fee');
            }
            if (!Schema::hasColumn('orders', 'ozon_payload')) {
                $table->json('ozon_payload')->nullable()->after('ozon_synced_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = [
                'ozon_tracking_number',
                'ozon_city_id',
                'ozon_city_name',
                'ozon_status_code',
                'ozon_status_label',
                'ozon_status_color',
                'ozon_delivery_note_ref',
                'ozon_delivered_fee',
                'ozon_returned_fee',
                'ozon_refused_fee',
                'ozon_synced_at',
                'ozon_payload',
            ];
            $existing = array_values(array_filter($cols, fn($c) => Schema::hasColumn('orders', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
