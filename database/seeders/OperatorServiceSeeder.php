<?php

namespace Database\Seeders;

use App\Models\OperatorService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class OperatorServiceSeeder extends Seeder
{
    /**
     * Bind operators to the services they handle.
     */
    public function run(): void
    {
        $operators = User::role('Operator')->get();

        if ($operators->isEmpty()) {
            $this->command?->warn('No operators found. Run UserSeeder first.');

            return;
        }

        // Every operator handles passport services, the rest are spread between operators.
        $distribution = [
            'ПАС' => [1, 2, 3, 4],
            'ТС' => [2, 3],
            'НАЛ' => [1, 4],
            'ПЕН' => [2],
            'ЗЕМ' => [3],
            'СПР' => [1, 2],
            'ВОД' => [4],
        ];

        foreach ($distribution as $abbreviation => $operatorIndexes) {
            $service = Service::where('abbreviation', $abbreviation)->first();

            if (!$service) {
                continue;
            }

            foreach ($operatorIndexes as $index) {
                $operator = $operators->get($index - 1);

                if ($operator) {
                    OperatorService::firstOrCreate([
                        'operator_id' => $operator->id,
                        'service_id' => $service->id,
                    ]);
                }
            }
        }
    }
}