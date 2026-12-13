<?php

use App\Http\Controllers\EntryController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

// No accounts: each timeline has a private link, /t/{code}. Anyone with the link can view and edit it.
Route::view('/', 'home')->name('home');
Route::post('/t', [SubjectController::class, 'store'])->middleware('throttle:10,1')->name('subjects.store');

// The view-only link: Present mode and nothing else.
Route::get('/v/{subject:view_code}', [SubjectController::class, 'view'])->name('subjects.view');
Route::get('/v/{subject:view_code}/images/{image}', [ImageController::class, 'show'])->whereNumber('image')->name('images.view');

Route::prefix('/t/{subject}')->group(function () {
    Route::get('/', [SubjectController::class, 'show'])->name('subjects.show');        // Present
    Route::get('/map', [SubjectController::class, 'mapEdit'])->name('subjects.map');   // Edit: the map with notes and edit links
    Route::get('/edit', [SubjectController::class, 'list'])->name('subjects.entries');
    Route::get('/list', fn (App\Models\Subject $subject) => redirect()->route('subjects.entries', $subject, 301)); // its old name
    Route::get('/download.txt', [SubjectController::class, 'text'])->name('subjects.text');
    Route::get('/settings', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::put('/', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/', [SubjectController::class, 'destroy'])->name('subjects.destroy');
    Route::post('/present-quotes', [SubjectController::class, 'presentQuotes'])->name('subjects.present-quotes');

    Route::get('/references', [App\Http\Controllers\SourceController::class, 'index'])->name('sources.index');
    Route::post('/references', [App\Http\Controllers\SourceController::class, 'store'])->name('sources.store');
    Route::put('/references/{source}', [App\Http\Controllers\SourceController::class, 'update'])->whereNumber('source')->name('sources.update');
    Route::delete('/references/{source}', [App\Http\Controllers\SourceController::class, 'destroy'])->whereNumber('source')->name('sources.destroy');
    Route::get('/images/{image}', [ImageController::class, 'show'])->whereNumber('image')->name('images.show');

    Route::pattern('type', 'locations|events|letters|publications|quotes');
    Route::get('/{type}/new', [EntryController::class, 'create'])->name('entries.create');
    Route::post('/{type}', [EntryController::class, 'store'])->middleware('throttle:120,1')->name('entries.store');
    Route::get('/{type}/{id}/edit', [EntryController::class, 'edit'])->whereNumber('id')->name('entries.edit');
    Route::put('/{type}/{id}', [EntryController::class, 'update'])->whereNumber('id')->name('entries.update');
    Route::delete('/{type}/{id}', [EntryController::class, 'destroy'])->whereNumber('id')->name('entries.destroy');
    Route::post('/{type}/{id}/present', [EntryController::class, 'togglePresent'])->whereNumber('id')->name('entries.present');
});
