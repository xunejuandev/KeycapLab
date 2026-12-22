<?php

use App\Http\Controllers\DesignController;
use App\Http\Controllers\DesignShareController;
use App\Http\Controllers\EditorController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('/editor', [EditorController::class, 'index'])->name('editor.index');
Route::get('/editor/{product:slug}', [EditorController::class, 'show'])->name('editor.show');

Route::get('/d/{design:share_slug}', [DesignShareController::class, 'show'])->name('shared-designs.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DesignController::class, 'index'])->name('dashboard');

    Route::post('designs', [DesignController::class, 'store'])->name('designs.store');
    Route::get('designs/{design}', [DesignController::class, 'show'])->name('designs.show');
    Route::put('designs/{design}', [DesignController::class, 'update'])->name('designs.update');
    Route::delete('designs/{design}', [DesignController::class, 'destroy'])->name('designs.destroy');
    Route::post('designs/{design}/share', [DesignShareController::class, 'store'])->name('designs.share.store');
    Route::delete('designs/{design}/share', [DesignShareController::class, 'destroy'])->name('designs.share.destroy');

    // A guest who wants to save lands here, is sent to log in, and comes back
    // to the editor afterwards through the intended URL.
    Route::get('editor/{product:slug}/masuk', fn (Product $product) => to_route('editor.show', $product))
        ->name('editor.login');
});

require __DIR__.'/settings.php';
