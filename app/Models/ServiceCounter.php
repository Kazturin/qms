<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Счётчик нумерации талонов конкретной услуги.
 * Источник истины для TicketService::nextNumberFor().
 */
class ServiceCounter extends Model
{
    protected $fillable = [
        'service_id',
        'last_number',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}