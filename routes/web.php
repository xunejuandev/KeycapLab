<?php

use App\Models\Product;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');
Route::get('/editor', function () {
    $product = Product::where('slug', 'keyboard-60')->firstOrFail();

    return Inertia::render('Editor', [
        'parts' => $product->parts,
        'groups' => $product->options['groups'],
    ]);
})->name('editor');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
