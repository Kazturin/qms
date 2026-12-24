<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Demo services of a public service center (MFC-style).
     */
    public function run(): void
    {
        $services = [
            ['name' => 'Паспортные вопросы', 'abbreviation' => 'ПАС'],
            ['name' => 'Регистрация транспортных средств', 'abbreviation' => 'ТС'],
            ['name' => 'Налоговые вычеты', 'abbreviation' => 'НАЛ'],
            ['name' => 'Пенсии и пособия', 'abbreviation' => 'ПЕН'],
            ['name' => 'Земля и недвижимость', 'abbreviation' => 'ЗЕМ'],
            ['name' => 'Справка о несудимости', 'abbreviation' => 'СПР'],
            ['name' => 'Запись на водителя', 'abbreviation' => 'ВОД'],
        ];

        foreach ($services as $service) {
            \App\Models\Service::firstOrCreate(
                ['abbreviation' => $service['abbreviation']],
                $service
            );
        }
    }
}