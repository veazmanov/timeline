<?php

use App\Http\Controllers\ChapterController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

// No accounts: each timeline has a private link, /t/{code}. Anyone with the link can view and edit it.
Route::get('/', [SubjectController::class, 'index'])->name('home');
Route::post('/t', [SubjectController::class, 'store'])->middleware('throttle:10,1')->name('subjects.store');

// The view-only link: Present mode and nothing else.
Route::get('/v/{subject:view_code}', [SubjectController::class, 'view'])->name('subjects.view');
Route::get('/v/{subject:view_code}/references', [App\Http\Controllers\SourceController::class, 'bibliography'])->name('sources.bibliography');
Route::get('/v/{subject:view_code}/references/{source}', [App\Http\Controllers\SourceController::class, 'view'])->whereNumber('source')->name('sources.view');
Route::get('/v/{subject:view_code}/images/{image}', [ImageController::class, 'show'])->whereNumber('image')->name('images.view');

Route::prefix('/t/{subject}')->group(function () {
    Route::get('/', [SubjectController::class, 'show'])->name('subjects.show');        // Present
    Route::get('/map', [SubjectController::class, 'mapEdit'])->name('subjects.map');   // Edit: the map with notes and edit links
    Route::get('/edit', [SubjectController::class, 'list'])->name('subjects.entries');
    Route::get('/list', fn (App\Models\Subject $subject) => redirect()->route('subjects.entries', $subject, 301)); // its old name
    Route::post('/order', [SubjectController::class, 'order'])->name('subjects.order');
    Route::get('/secondary-lit.txt', [SubjectController::class, 'secondaryLit'])->name('subjects.secondary-lit');
    Route::get('/download.txt', [SubjectController::class, 'text'])->name('subjects.text');
    Route::get('/settings', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::put('/', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/', [SubjectController::class, 'destroy'])->name('subjects.destroy');

    Route::get('/references', [App\Http\Controllers\SourceController::class, 'index'])->name('sources.index');
    Route::get('/references/bibliography', [App\Http\Controllers\SourceController::class, 'bibliography'])->name('sources.bibliography.edit');
    Route::post('/references/order', [App\Http\Controllers\SourceController::class, 'order'])->name('sources.order');
    Route::post('/references', [App\Http\Controllers\SourceController::class, 'store'])->name('sources.store');
    Route::put('/references/{source}', [App\Http\Controllers\SourceController::class, 'update'])->whereNumber('source')->name('sources.update');
    Route::delete('/references/{source}', [App\Http\Controllers\SourceController::class, 'destroy'])->whereNumber('source')->name('sources.destroy');
    Route::post('/suggestions', [App\Http\Controllers\SuggestionController::class, 'store'])->middleware('throttle:30,1')->name('suggestions.store');
    Route::post('/suggestions/all', [App\Http\Controllers\SuggestionController::class, 'all'])->name('suggestions.all');
    Route::get('/history', [App\Http\Controllers\HistoryController::class, 'index'])->name('history.index');
    Route::post('/history/{change}/undo', [App\Http\Controllers\HistoryController::class, 'undo'])->whereNumber('change')->name('history.undo');
    Route::get('/places', [App\Http\Controllers\PlaceController::class, 'index'])->name('places.index');
    Route::post('/places', [App\Http\Controllers\PlaceController::class, 'store'])->name('places.store');
    Route::put('/places/{place}', [App\Http\Controllers\PlaceController::class, 'update'])->whereNumber('place')->name('places.update');
    Route::delete('/places/{place}', [App\Http\Controllers\PlaceController::class, 'destroy'])->whereNumber('place')->name('places.destroy');
    Route::get('/people', [App\Http\Controllers\PersonController::class, 'index'])->name('people.index');
    Route::post('/people', [App\Http\Controllers\PersonController::class, 'store'])->name('people.store');
    Route::put('/people/{person}', [App\Http\Controllers\PersonController::class, 'update'])->whereNumber('person')->name('people.update');
    Route::delete('/people/{person}', [App\Http\Controllers\PersonController::class, 'destroy'])->whereNumber('person')->name('people.destroy');
    Route::get('/images/{image}', [ImageController::class, 'show'])->whereNumber('image')->name('images.show');

    Route::get('/chapters/new', [ChapterController::class, 'form'])->name('chapters.create');
    Route::post('/chapters', [ChapterController::class, 'save'])->name('chapters.store');
    Route::get('/chapters/{id}/edit', [ChapterController::class, 'form'])->whereNumber('id')->name('chapters.edit');
    Route::put('/chapters/{id}', [ChapterController::class, 'save'])->whereNumber('id')->name('chapters.update');
    Route::delete('/chapters/{id}', [ChapterController::class, 'destroy'])->whereNumber('id')->name('chapters.destroy');

    Route::pattern('type', 'locations|events|letters|publications|quotes|documents');
    Route::get('/{type}/new', [EntryController::class, 'create'])->name('entries.create');
    Route::post('/{type}', [EntryController::class, 'store'])->middleware('throttle:120,1')->name('entries.store');
    Route::get('/{type}/{id}/edit', [EntryController::class, 'edit'])->whereNumber('id')->name('entries.edit');
    Route::put('/{type}/{id}', [EntryController::class, 'update'])->whereNumber('id')->name('entries.update');
    Route::delete('/{type}/{id}', [EntryController::class, 'destroy'])->whereNumber('id')->name('entries.destroy');
    // Remove, on the edit form: one part, extract or picture, at once
    Route::delete('/{type}/{id}/{kind}/{item}', [EntryController::class, 'remove'])->whereNumber(['id', 'item'])->whereIn('kind', ['parts', 'extracts', 'images'])->name('entries.remove');
    Route::post('/{type}/{id}/confirm', [App\Http\Controllers\SuggestionController::class, 'confirm'])->whereNumber('id')->name('entries.confirm');
    Route::post('/{type}/{id}/present', [EntryController::class, 'togglePresent'])->whereNumber('id')->name('entries.present');
});
