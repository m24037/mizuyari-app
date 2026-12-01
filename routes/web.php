<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\LineSettingController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\PlantImportController;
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

    Route::patch('/settings/line', [LineSettingController::class, 'update'])->name('line-settings.update');
    Route::post('/settings/line/test', [LineSettingController::class, 'test'])
        ->middleware('throttle:5,1')
        ->name('line-settings.test');

    Route::get('/summary', [SummaryController::class, 'index'])->name('summary.index');

    // plants/import は resource('plants') より前に置く（{plant} に食われるため）
    Route::get('plants/import', [PlantImportController::class, 'create'])->name('plants.import.create');
    Route::post('plants/import', [PlantImportController::class, 'store'])->name('plants.import.store');

    Route::get('/demo', [DemoController::class, 'index'])->name('demo.index');
    Route::post('/demo/water', [DemoController::class, 'water'])->name('demo.water');
    Route::post('/demo/reset', [DemoController::class, 'reset'])->name('demo.reset');
    Route::post('/demo/notify', [DemoController::class, 'notify'])->name('demo.notify');

    Route::get('/plants/{plant}/photo', [PlantController::class, 'photo'])->name('plants.photo');
    Route::get('/plants/{plant}/watering-logs/{wateringLog}/photo', [WateringLogEntryController::class, 'photo'])
        ->scopeBindings()
        ->name('plants.watering-logs.photo');

    Route::resource('plants', PlantController::class);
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
