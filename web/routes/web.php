<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UsageController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MeasurementSessionController;
use App\Http\Controllers\OperatorPatientController;
use App\Http\Controllers\PatientDashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('auth')
    ->name('locale.update');

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/sessions/{session}', [MeasurementSessionController::class, 'show'])
        ->name('sessions.show');

    Route::get('/sessions/{session}/report', [ReportController::class, 'show'])
        ->name('sessions.report');

    /*
    |----------------------------------------------------------------------
    | Live updates (polling)
    |----------------------------------------------------------------------
    */

    Route::get('/live/session/{session}', [LiveUpdateController::class, 'session'])
        ->name('live.session');

    Route::get('/live/dashboard', [LiveUpdateController::class, 'dashboard'])
        ->name('live.dashboard');

    /*
    |----------------------------------------------------------------------
    | Billing
    |----------------------------------------------------------------------
    */

    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');

        // Only clinic staff may record a payment.
        Route::post('/', [PaymentController::class, 'store'])
            ->middleware('role:'.User::ROLE_OPERATOR.','.User::ROLE_ADMIN)
            ->name('store');
    });

    /*
    |----------------------------------------------------------------------
    | Clinic operator
    |----------------------------------------------------------------------
    */

    Route::prefix('operator')->name('operator.')->middleware('role:'.User::ROLE_OPERATOR)->group(function () {
        Route::get('/patients', [OperatorPatientController::class, 'index'])->name('patients');
        Route::post('/patients', [OperatorPatientController::class, 'store'])->name('patients.store');
        Route::get('/patients/{patient}', [OperatorPatientController::class, 'show'])->name('patients.show');
        Route::post('/patients/{patient}/consent', [OperatorPatientController::class, 'storeConsent'])
            ->name('patients.consent');
        Route::post('/patients/{patient}/sessions', [OperatorPatientController::class, 'startSession'])
            ->name('patients.sessions');
    });

    /*
    |----------------------------------------------------------------------
    | Doctor
    |----------------------------------------------------------------------
    */

    Route::prefix('doctor')->name('doctor.')->middleware('role:'.User::ROLE_DOCTOR)->group(function () {
        Route::get('/patients', [DoctorController::class, 'patients'])->name('patients');
        Route::get('/flagged', [DoctorController::class, 'flagged'])->name('flagged');
        Route::get('/notes', [DoctorController::class, 'notes'])->name('notes');
        Route::post('/sessions/{session}/notes', [DoctorController::class, 'storeNote'])
            ->name('sessions.notes');
    });

    /*
    |----------------------------------------------------------------------
    | Patient
    |----------------------------------------------------------------------
    */

    Route::prefix('patient')->name('patient.')->middleware('role:'.User::ROLE_PATIENT)->group(function () {
        Route::get('/', [PatientDashboardController::class, 'index'])->name('dashboard');
        Route::get('/sessions', [PatientDashboardController::class, 'sessions'])->name('sessions');
    });

    /*
    |----------------------------------------------------------------------
    | Administration
    |----------------------------------------------------------------------
    */

    Route::prefix('admin')->name('admin.')->middleware('role:'.User::ROLE_ADMIN)->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');

        Route::get('/clinics', [AdminController::class, 'clinics'])->name('clinics');
        Route::post('/clinics', [AdminController::class, 'storeClinic'])->name('clinics.store');

        Route::get('/devices', [AdminController::class, 'devices'])->name('devices');
        Route::post('/devices', [AdminController::class, 'storeDevice'])->name('devices.store');

        Route::get('/usage', UsageController::class)->name('usage');
    });
});
