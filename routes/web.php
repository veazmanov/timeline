<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SubjectController::class, 'index'])->name('home');

// Passwordless sign-in
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'send'])->middleware('throttle:5,10');
    Route::get('/login/{user}', [AuthController::class, 'confirm'])->middleware('signed')->name('login.link');
    Route::post('/login/{user}', [AuthController::class, 'consume'])->middleware(['signed', 'throttle:10,10']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Editing (signed in)
Route::middleware('auth')->group(function () {
    Route::get('/subjects/new', [SubjectController::class, 'create'])->name('subjects.create');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::get('/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::put('/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

    Route::pattern('type', 'locations|letters|publications|quotes');
    Route::get('/{subject}/{type}/new', [EntryController::class, 'create'])->name('entries.create');
    Route::post('/{subject}/{type}', [EntryController::class, 'store'])->name('entries.store');
    Route::get('/{subject}/{type}/{id}/edit', [EntryController::class, 'edit'])->whereNumber('id')->name('entries.edit');
    Route::put('/{subject}/{type}/{id}', [EntryController::class, 'update'])->whereNumber('id')->name('entries.update');
    Route::delete('/{subject}/{type}/{id}', [EntryController::class, 'destroy'])->whereNumber('id')->name('entries.destroy');
});

// Public pages
Route::get('/{subject}', [SubjectController::class, 'show'])->name('subjects.show');
Route::get('/{subject}/list', [SubjectController::class, 'list'])->name('subjects.list');
