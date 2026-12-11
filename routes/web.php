<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/leads/{lead}', [DashboardController::class, 'lead'])->name('dashboard.lead');
    Route::patch('/dashboard/leads/{lead}/attend', [DashboardController::class, 'attend'])->name('dashboard.lead.attend');
    Route::patch('/dashboard/leads/{lead}/quote-sent', [DashboardController::class, 'quoteSent'])->name('dashboard.lead.quote-sent');
    Route::patch('/dashboard/leads/{lead}/client', [DashboardController::class, 'markAsClient'])->name('dashboard.lead.client');
    Route::patch('/dashboard/leads/{lead}/discard', [DashboardController::class, 'discard'])->name('dashboard.lead.discard');
    Route::patch('/dashboard/leads/{lead}/no-show', [DashboardController::class, 'noShow'])->name('dashboard.lead.no-show');
    Route::patch('/dashboard/leads/{lead}/quote-no-reply', [DashboardController::class, 'quoteNoReply'])->name('dashboard.lead.quote-no-reply');
    Route::patch('/dashboard/leads/{lead}/archive', [DashboardController::class, 'archive'])->name('dashboard.lead.archive');

    Route::get('/prospectos', [LeadController::class, 'index'])->name('leads.index');
    Route::patch('/dashboard/leads/{lead}/unarchive', [DashboardController::class, 'unarchive'])->name('dashboard.lead.unarchive');
});

Route::middleware('auth')->group(function () {
    Route::get('/preguntas', [QuestionController::class, 'index'])->name('questions.index');
    Route::post('/preguntas', [QuestionController::class, 'store'])->name('questions.store');
    Route::patch('/preguntas/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::delete('/preguntas/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
