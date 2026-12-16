<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');
Route::get('/editor', fn () => Inertia::render('Keyboard60', [
    'parts' => File::json(database_path('data/keyboard-60.json'), JSON_THROW_ON_ERROR),
]))->name('editor');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
