<?php

use App\Models\Ticket;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return true;
});

Broadcast::channel('private.ticket.created', function ($user) {
    return !is_null($user);
});

Broadcast::channel('ticket.{ticketKey}', function ($user, $ticketKey) {
    Log::info('Проверка авторизации канала');
    return true;
  //  return Ticket::where('key', $ticketKey)->exists();
});
Broadcast::channel('queue.{serviceId}', function ($user, $serviceId) {
    return true;
});