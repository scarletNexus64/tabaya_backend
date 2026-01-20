<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    // Rediriger les admins vers le dashboard Filament
    if (auth()->user()->isAdmin()) {
        return redirect('/admin');
    }

    // Rediriger les porteurs de projet vers leur espace
    if (auth()->user()->isProjectOwner()) {
        return redirect('/admin'); // Pour l'instant, même dashboard
    }

    // Utilisateurs normaux - dashboard simple
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin Routes - Maintenant gérées par Filament
// Voir: app/Providers/Filament/AdminPanelProvider.php
// Les ressources Filament sont auto-découvertes dans: app/Filament/Resources/

require __DIR__.'/auth.php';
