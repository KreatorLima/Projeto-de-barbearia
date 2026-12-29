<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SchedulingController;
use App\Http\Controllers\BarberUnavailabilityController;
use App\Http\Controllers\Auth\GoogleAuthController;

Route::get('/', [DashboardController::class, 'landing'])->name('home');

Route::get('/dashboard', [DashboardController::class, 'redirect'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard'); // Rota mudada para ir para a dashboard do user/superadmin/admin

Route::middleware(['auth', 'verified', 'last.activity'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard do Cliente
    Route::middleware(['role:client'])->group(function () {
        Route::get('/client/dashboard', [DashboardController::class, 'clientIndex'])->name('client.dashboard');
        Route::get('/agendamento', [SchedulingController::class, 'index'])->name('scheduling.index');
        Route::get('/client/agendamentos', [SchedulingController::class, 'myAppointments'])->name('client.schedulings.index');
        Route::put('/client/agendamentos/{scheduling}', [SchedulingController::class, 'update'])->name('client.schedulings.update');
        Route::delete('/client/agendamentos/{scheduling}', [SchedulingController::class, 'destroy'])->name('client.schedulings.destroy');
        Route::post('/agendamento', [SchedulingController::class, 'store'])->name('agendamentos.store');
    });

    // Dashboard do Gerente
    Route::middleware(['role:manager'])->group(function () {
        Route::get('/manager/dashboard', [DashboardController::class, 'managerIndex'])->name('manager.dashboard');
        Route::post('/manager/indisponibilidades', [BarberUnavailabilityController::class, 'store'])->name('manager.unavailabilities.store');
        Route::delete('/manager/indisponibilidades/{unavailability}', [BarberUnavailabilityController::class, 'destroy'])->name('manager.unavailabilities.destroy');
    });

    // Dashboard e Ações do Admin
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'adminIndex'])->name('admin.dashboard');
        
        // Atualizar Meta Mensal
        Route::post('/admin/meta', [DashboardController::class, 'updateMeta'])->name('admin.updateMeta');
        
        // Cadastrar Novo Barbeiro
        Route::post('/admin/barbeiros', [DashboardController::class, 'store'])->name('admin.barbers.store');
        Route::put('/admin/barbeiros/{barber}', [DashboardController::class, 'updateBarber'])->name('admin.barbers.update');
        Route::delete('/admin/barbeiros/{barber}', [DashboardController::class, 'destroyBarber'])->name('admin.barbers.destroy');
    });
});

// Agendamentos
Route::match(['get', 'post'], '/agendamentos/{scheduling}/confirmar', [SchedulingController::class, 'confirmByBarber'])
    ->middleware('signed')
    ->name('scheduling.confirm');

Route::post('/agendamentos/{id}/status', [SchedulingController::class, 'updateStatus'])
    ->name('scheduling.updateStatus');


// Rotas Google Auth
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
    ->name('auth.google');

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('auth.google.callback');

require __DIR__.'/auth.php';
