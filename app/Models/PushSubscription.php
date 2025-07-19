<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class PushSubscription extends Model
{
    use Notifiable, HasPushSubscriptions;

    protected $fillable = [
        'endpoint',
        'public_key',
        'auth_token',
        'ticket_key',
    ];

    /**
     * @return array
     */

    public function routeNotificationForWebPush(): Collection
    {
        return $this->newCollection([$this]);
    }
}
