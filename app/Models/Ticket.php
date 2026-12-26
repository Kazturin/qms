<?php

namespace App\Models;

use App\Enums\TicketStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use NotificationChannels\WebPush\HasPushSubscriptions;

class Ticket extends Model
{
    use Notifiable, HasPushSubscriptions, HasFactory;

    protected $fillable = [
        'number',
        'operator_id',
        'status',
        'service_id',
        'key',
        'confirmation_hash',
        'called_at',
    ];

    protected $hidden = ['confirmation_hash'];

    protected function casts(): array
    {
        return [
            'status' => TicketStatusEnum::class,
            'called_at' => 'datetime',
        ];
    }

    protected function calledAt(): Attribute
    {
        return Attribute::set(fn ($value) => $value === null
            ? null
            : $this->asDateTime($value)->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s.u'));
    }

    public function operator(){
        return $this->hasOne(User::class,'id','operator_id');
    }

    public function service(){
        return $this->hasOne(Service::class,'id','service_id');
    }

    public function isWaiting(): bool
    {
        return $this->operator_id === null && $this->status === TicketStatusEnum::STATUS_WAITING;
    }

    public function isCalled(): bool
    {
        return $this->status === TicketStatusEnum::STATUS_IN_PROGRESS && $this->operator_id !== null;
    }

    public static function startOfWorkday(): Carbon
    {
        return now(config('tickets.timezone'))->startOfDay()->setTimezone(config('app.timezone'));
    }

    public function scopeIssuedToday(Builder $query): Builder
    {
        return $this->withinWorkday($query, 'tickets.created_at');
    }

    public function scopeCalledToday(Builder $query): Builder
    {
        return $this->withinWorkday($query, 'tickets.called_at');
    }

    private function withinWorkday(Builder $query, string $column): Builder
    {
        $start = self::startOfWorkday();
        $end = $start->copy()->setTimezone(config('tickets.timezone'))->addDay()->setTimezone(config('app.timezone'));

        return $query
            ->where($column, '>=', $start)
            ->where($column, '<', $end);
    }

    // public static function boot()
    // {
    //     parent::boot();

    //     static::updating(function (Ticket $item) {

    //         if ($item->operator_id == null){
    //             $item->attributes['operator_id'] = auth()->user()->id;
    //             return true;
    //         }
    //         return false;
    //     });
    // }

}
