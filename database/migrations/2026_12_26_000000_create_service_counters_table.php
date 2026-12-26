<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Счётчики нумерации по услугам. last_number увеличивается атомарным
     * UPDATE ... last_number = last_number + 1, поэтому два параллельных
     * запроса никогда не получат одинаковый номер (в отличие от чтения
     * последнего тикета, где гонка возникает, когда тикетов ещё нет).
     */
    public function up(): void
    {
        Schema::create('service_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\Service::class)->unique()->cascadeOnDelete();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        // Инициализация для уже существующих услуг: берём последний
        // выпущенный номер из тикетов, чтобы нумерация продолжилась.
        $services = DB::table('services')->pluck('id');

        foreach ($services as $serviceId) {
            $lastNumber = DB::table('tickets')
                ->where('service_id', $serviceId)
                ->orderByDesc('id')
                ->value('number');

            DB::table('service_counters')->insert([
                'service_id' => $serviceId,
                'last_number' => (int) preg_replace('/[^0-9]/', '', (string) $lastNumber),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_counters');
    }
};