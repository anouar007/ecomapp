<?php

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'is_edited')) {
                $table->boolean('is_edited')->default(false)->index()->after('stock_deducted');
            }
            if (!Schema::hasColumn('orders', 'edited_at')) {
                $table->timestamp('edited_at')->nullable()->after('is_edited');
            }
            if (!Schema::hasColumn('orders', 'edited_by')) {
                $table->foreignId('edited_by')->nullable()->after('edited_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'edit_summary')) {
                $table->string('edit_summary', 255)->nullable()->after('edited_by');
            }
        });

        // Backfill orders that already have recorded item edits/replacements/removals in activity_logs
        if (Schema::hasTable('activity_logs')) {
            $orderLogs = DB::table('activity_logs')
                ->where('subject_type', Order::class)
                ->where(function ($q) {
                    $q->where('description', 'like', 'Remplacement produit%')
                        ->orWhere('description', 'like', 'Modification article%')
                        ->orWhere('description', 'like', 'Retrait article%')
                        ->orWhere('description', 'like', 'Ajout article%');
                })
                ->orderBy('id')
                ->get(['subject_id', 'user_id', 'description', 'created_at']);

            foreach ($orderLogs as $log) {
                DB::table('orders')
                    ->where('id', $log->subject_id)
                    ->update([
                        'is_edited' => true,
                        'edited_at' => $log->created_at,
                        'edited_by' => $log->user_id,
                        'edit_summary' => mb_substr((string) $log->description, 0, 250),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'edited_by')) {
                $table->dropConstrainedForeignId('edited_by');
            }
            foreach (['is_edited', 'edited_at', 'edit_summary'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
