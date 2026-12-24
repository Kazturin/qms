<?php

namespace App\Http\Controllers;

use App\Events\TicketCreatedEvent;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Str;

class SiteController extends Controller
{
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
        $ticket = Ticket::create([
            'number' => $this->getTicketNumber($service),
            'operator_id' => null,
            'status' => Ticket::STATUS_WAITING,
            'service_id' => $service->id,
            'key' => Str::random(20),
        ]);

        event(new TicketCreatedEvent($ticket));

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
        $data = Ticket::where('status', Ticket::STATUS_IN_PROGRESS)
            ->with('operator')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->toArray();

        return view('site.display', compact('data'));
    }

    private function getTicketNumber(Service $service): string
    {
        $ticket = Ticket::where('service_id', $service->id)->orderByDesc('id')->first();

        if ($ticket) {
            $number = preg_replace('/[^0-9]/', '', $ticket->number);
            return $service->abbreviation . strval($number + 1);
        }

        return $service->abbreviation . '1';
    }
}
