<?php

use App\Http\Controllers\EditorController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('/editor', [EditorController::class, 'index'])->name('editor.index');
Route::get('/editor/{product:slug}', [EditorController::class, 'show'])->name('editor.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
