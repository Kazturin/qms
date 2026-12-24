<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Demo users: one admin, two managers and several operators.
     *
     * Demo password for every account: password
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Иванов Иван Иванович',
                'login' => 'admin',
                'email' => 'admin@qms.local',
                'role' => RolesEnum::ADMIN,
            ],
            [
                'name' => 'Петрова Мария Сергеевна',
                'login' => 'manager',
                'email' => 'manager@qms.local',
                'role' => RolesEnum::MANAGER,
            ],
            [
                'name' => 'Сидоров Алексей Николаевич',
                'login' => 'manager2',
                'email' => 'manager2@qms.local',
                'role' => RolesEnum::MANAGER,
            ],
            [
                'name' => 'Кузнецова Ольга Дмитриевна',
                'login' => 'operator1',
                'email' => 'operator1@qms.local',
                'role' => RolesEnum::OPERATOR,
                'number' => 101,
            ],
            [
                'name' => 'Смирнов Дмитрий Андреевич',
                'login' => 'operator2',
                'email' => 'operator2@qms.local',
                'role' => RolesEnum::OPERATOR,
                'number' => 102,
            ],
            [
                'name' => 'Волкова Анна Викторовна',
                'login' => 'operator3',
                'email' => 'operator3@qms.local',
                'role' => RolesEnum::OPERATOR,
                'number' => 103,
            ],
            [
                'name' => 'Морозов Кирилл Олегович',
                'login' => 'operator4',
                'email' => 'operator4@qms.local',
                'role' => RolesEnum::OPERATOR,
                'number' => 104,
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'login' => $data['login'],
                    'password' => Hash::make('password'),
                    'number' => $data['number'] ?? null,
                ]
            );

            $user->syncRoles([$data['role']]);
        }
    }
}