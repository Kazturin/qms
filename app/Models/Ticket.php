<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class Ticket extends Model
{
    use Notifiable, HasPushSubscriptions, HasFactory;

    protected $fillable = [
        'number',
        'operator_id',
        'status',
        'service_id',
        'key'
    ];

    const STATUS_WAITING = 0;
    const STATUS_IN_PROGRESS =1;
    const STATUS_ARCHIVED = 2;
    const STATUS_DELETED = 3;

    public function operator(){
        return $this->hasOne(User::class,'id','operator_id');
    }

    public function service(){
        return $this->hasOne(Service::class,'id','service_id');
    }

    public function isWaiting(): bool
    {
        return $this->operator_id === null && $this->status === self::STATUS_WAITING;
    }

    public function isCalled(): bool
    {
        return $this->operator_id !== null;
    }

    public function scopeWaitingForOperator(Builder $query, array $serviceIds): void
{
    $query->with('service')
          ->whereIn('service_id', $serviceIds)
          ->where('status', self::STATUS_WAITING) // Используем константу из модели
          ->whereDate('created_at', Carbon::today())
          ->orderBy('id');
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
