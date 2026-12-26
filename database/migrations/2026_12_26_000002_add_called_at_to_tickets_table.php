<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dateTime('called_at', 6)->nullable();
            $table->index(['called_at', 'id']);
        });

        // Для ранее вызванных и завершённых талонов известна только дата последнего изменения.
        DB::table('tickets')
            ->whereNull('called_at')
            ->whereNotNull('operator_id')
            ->whereIn('status', [1, 2])
            ->update(['called_at' => DB::raw('COALESCE(updated_at, created_at)')]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['called_at', 'id']);
            $table->dropColumn('called_at');
        });
    }
};
