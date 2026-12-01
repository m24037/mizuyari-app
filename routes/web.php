<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\WateringLogController;
use App\Http\Controllers\WateringLogEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [PlantController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('plants', PlantController::class);

    Route::get('/summary', [SummaryController::class, 'index'])->name('summary.index');

    Route::get('/demo', [DemoController::class, 'index'])->name('demo.index');
    Route::post('/demo/water', [DemoController::class, 'water'])->name('demo.water');
    Route::post('/demo/reset', [DemoController::class, 'reset'])->name('demo.reset');
    Route::post('/demo/notify', [DemoController::class, 'notify'])->name('demo.notify');

    Route::get('/plants/{plant}/photo', [PlantController::class, 'photo'])->name('plants.photo');
    Route::get('/plants/{plant}/watering-logs/{wateringLog}/photo', [WateringLogEntryController::class, 'photo'])
        ->scopeBindings()
        ->name('plants.watering-logs.photo');
    Route::resource('plants.watering-logs', WateringLogEntryController::class)
        ->only(['create', 'store'])
        ->scoped();

    Route::get('/calendar', [CalendarController::class, 'index'])
        ->name('calendar.index');

    Route::get('/calendar/events', [CalendarController::class, 'events'])
        ->name('calendar.events');
});

Route::middleware('auth')->group(function () {
    Route::resource('plants.watering-logs', WateringLogController::class)
        ->only(['index', 'edit', 'update', 'destroy'])
        ->scoped();
});

require __DIR__.'/auth.php';
