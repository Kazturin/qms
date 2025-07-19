<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use NotificationChannels\WebPush\PushSubscription;

class PushSubscriptionController extends Controller
{
    public function store(Request $request)
    {
   
        $validated = $request->validate([
            'subscription.endpoint' => 'required|url',
            'subscription.keys.p256dh' => 'required|string',
            'subscription.keys.auth' => 'required|string',
            'subscribable_id' => 'required',
        ]);

        $ticket = Ticket::find($validated['subscribable_id']);

    //    dd($ticket); // Debugging line to check if ticket is found
        if($ticket){
            $ticket->updatePushSubscription(
                $validated['subscription']['endpoint'], 
                $validated['subscription']['keys']['p256dh'], 
                $validated['subscription']['keys']['auth'], 
                null);
        }

        return response()->json(['success' => true]);
    }
}
