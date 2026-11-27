<?php

use App\Http\Controllers\ProfileController;
use App\Models\Stage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/dashboard', function () {
    $stages = Stage::with(['leads' => fn ($q) => $q->orderByDesc('created_at')])
        ->orderBy('position')
        ->get();

    return view('dashboard', compact('stages'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
