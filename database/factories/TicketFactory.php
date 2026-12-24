<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->bothify('??###'),
            'operator_id' => null,
            'status' => Ticket::STATUS_WAITING,
            'service_id' => Service::factory(),
            'key' => Str::random(20),
        ];
    }

    /**
     * Indicate that the ticket is in progress with the given operator.
     */
    public function inProgress(?User $operator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Ticket::STATUS_IN_PROGRESS,
            'operator_id' => $operator instanceof User ? $operator->id : User::factory(),
        ]);
    }

    /**
     * Indicate that the ticket is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Ticket::STATUS_ARCHIVED,
            'operator_id' => User::factory(),
        ]);
    }
}