<?php

use App\Http\Controllers\BinController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IotController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PublicPagesController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TruckController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPagesController::class, 'home'])->name('home');
Route::get('/about', [PublicPagesController::class, 'about'])->name('about');
Route::get('/contact', [PublicPagesController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicPagesController::class, 'sendContact'])
    ->middleware('throttle:5,1')
    ->name('contact.send');

require __DIR__.'/auth.php';

Route::get('/language/{locale}', [LocaleController::class, 'update'])->name('language.update');
Route::get('/transparency', [OperationsController::class, 'transparency'])->name('transparency');
Route::get('/api/transparency', [OperationsController::class, 'transparencyApi'])->name('api.transparency');
Route::get('/pickers/register', [OperationsController::class, 'registerPicker'])->name('pickers.register');
Route::post('/pickers/register', [OperationsController::class, 'storePicker'])
    ->middleware('throttle:5,1')
    ->name('pickers.store');
Route::get('/collections/proof/{token}', [CollectionController::class, 'proof'])
    ->whereAlphaNumeric('token')
    ->name('collections.proof');
Route::post('/collections/proof/{token}', [CollectionController::class, 'verifyProof'])
    ->whereAlphaNumeric('token')
    ->middleware('throttle:10,1')
    ->name('collections.proof.verify');
Route::post('/api/reports/offline', [OperationsController::class, 'offlineReport'])
    ->middleware('throttle:10,1')
    ->name('api.reports.offline');
Route::post('/api/weather/alerts', [OperationsController::class, 'storeWeatherAlert'])
    ->middleware('throttle:30,1')
    ->name('api.weather.alerts');

Route::post('/api/iot/update', [IotController::class, 'update'])->name('iot.update');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/map', [DashboardController::class, 'map'])->name('map');
    Route::get('/api/illegal-dumping-heatmap', [OperationsController::class, 'illegalDumpingHeatmap'])
        ->middleware('role:admin')
        ->name('api.illegal-dumping-heatmap');
    Route::get('/api/contractor-scorecards', [OperationsController::class, 'scorecards'])
        ->middleware('role:admin')
        ->name('api.contractor-scorecards');
    Route::get('/pickers', [OperationsController::class, 'pickerIndex'])
        ->middleware('role:admin')
        ->name('pickers.index');
    Route::patch('/pickers/{wastePicker}/status', [OperationsController::class, 'updatePickerStatus'])
        ->middleware('role:admin')
        ->name('pickers.status');
    Route::patch('trucks/{truck}/location', [TruckController::class, 'updateLocation'])
        ->middleware('role:admin,collector')
        ->name('trucks.location');

    Route::resource('reports', ReportController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('reports/{report}/comments', [ReportController::class, 'comment'])->name('reports.comment');

    Route::middleware('role:admin,collector')->group(function () {
        Route::get('collections', [CollectionController::class, 'index'])->name('collections.index');
        Route::get('collections/{collection}', [CollectionController::class, 'show'])->whereNumber('collection')->name('collections.show');
        Route::patch('collections/{collection}/complete', [CollectionController::class, 'complete'])->name('collections.complete');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('bins', BinController::class);
        Route::resource('trucks', TruckController::class);
        Route::get('collections/create', [CollectionController::class, 'create'])->name('collections.create');
        Route::post('collections', [CollectionController::class, 'store'])->name('collections.store');
        Route::delete('collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');
        Route::patch('reports/{report}/status', [ReportController::class, 'updateStatus'])->name('reports.updateStatus');
        Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
        Route::get('/iot/simulate', [IotController::class, 'simulate'])->name('iot.simulate');
        Route::post('/iot/tick', [IotController::class, 'tick'])->name('iot.tick');
        Route::post('/iot/reset', [IotController::class, 'reset'])->name('iot.reset');
    });
});
