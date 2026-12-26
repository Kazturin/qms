<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Ticket;
use App\Services\TicketService;

class SiteController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function services()
    {
        $services = Service::all();
        return view('site.services', compact('services'));
    }

    public function servicesPrint()
    {
        $services = Service::all();
        return view('site.services-print', compact('services'));
    }

    public function ticketCreate(Service $service)
    {
        $ticket = $this->ticketService->create($service);

        return redirect()->route('ticket', ['key' => $ticket->key]);
    }

    public function ticket(string $key)
    {
        $ticket = Ticket::where('key', $key)->first();

        if (!$ticket) {
            abort(404);
        }

        return view('site.ticket', compact('ticket'));
    }

    public function display()
    {
        // Данные табло загружает Livewire-компонент <livewire:tickets-display>.
        return view('site.display');
    }
}
