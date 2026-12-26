<?php

use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Cookie;

Route::post('admin/language', function () {
    $locale = request()->input('locale');

    if (in_array($locale, ['kk', 'ru'])) {
        Cookie::queue('locale', $locale, 4320);
        app()->setLocale($locale);
    }

    return redirect()->back();
})->name('filament.admin.language');

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'services')->name('services');
    Route::get('/print', 'servicesPrint')->name('services-print');
    Route::get('/ticket-create/{service}', 'ticketCreate')
        ->middleware('throttle:10,1')
        ->name('ticket-create');
    Route::any('/ticket/{key}', 'ticket')->name('ticket');
    Route::get('/display', 'display')->name('display');
});

Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])
    ->middleware('throttle:10,1');

