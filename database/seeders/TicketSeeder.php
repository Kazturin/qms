<?php

namespace Database\Seeders;

use App\Enums\TicketStatusEnum;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TicketSeeder extends Seeder
{
    /**
     * Demo tickets for today: a few in progress, some waiting in queue
     * and tickets already served.
     */
    public function run(): void
    {
        $operators = User::role('Operator')->orderBy('number')->get();

        if ($operators->isEmpty() || Service::count() === 0) {
            $this->command?->warn('No operators or services found. Run other seeders first.');

            return;
        }

        $services = Service::all();

        // Tickets currently being served by operators.
        $inProgress = 0;
        foreach ($services as $service) {
            $operatorsByService = User::role('Operator')
                ->whereHas('services', fn ($query) => $query->where('services.id', $service->id))
                ->get();

            // One ticket per operator for this service, at most two.
            foreach ($operatorsByService->take(2) as $operator) {
                $this->createTicket($service, $operator, TicketStatusEnum::STATUS_IN_PROGRESS);
                $inProgress++;
            }
        }

        // Tickets waiting in the queue for today.
        $waiting = 0;
        foreach ($services as $service) {
            $count = fake()->numberBetween(2, 6);

            for ($i = 0; $i < $count; $i++) {
                $this->createTicket($service, null, TicketStatusEnum::STATUS_WAITING);
                $waiting++;
            }
        }

        // Tickets served earlier today.
        $completed = 0;
        foreach ($services as $service) {
            $count = fake()->numberBetween(3, 8);

            for ($i = 0; $i < $count; $i++) {
                $operator = $operators->random();
                $this->createTicket($service, $operator, TicketStatusEnum::STATUS_COMPLETED);
                $completed++;
            }
        }

        $this->command?->info(sprintf(
            'Seeded tickets: %d in progress, %d waiting, %d completed.',
            $inProgress,
            $waiting,
            $completed
        ));
    }

    /**
     * Create a single ticket with a per-service sequential number,
     * mirroring the numbering logic of App\Services\TicketService.
     */
    private function createTicket(Service $service, ?User $operator, TicketStatusEnum $status): Ticket
    {
        $last = Ticket::where('service_id', $service->id)->orderByDesc('id')->first();
        $current = $last ? (int) preg_replace('/[^0-9]/', '', $last->number) : 0;

        $ticket = Ticket::create([
            'number' => $service->abbreviation . ($current + 1),
            'operator_id' => $operator?->id,
            'status' => $status,
            'service_id' => $service->id,
            'key' => Str::random(20),
        ]);

        $createdAt = now()->subMinutes(fake()->numberBetween(1, 240))->max(Ticket::startOfWorkday());

        $ticket->forceFill([
            'created_at' => $createdAt,
            'called_at' => $operator ? now()->subMinutes(fake()->numberBetween(0, 120))->max($createdAt) : null,
        ])->save();

        return $ticket;
    }
}
