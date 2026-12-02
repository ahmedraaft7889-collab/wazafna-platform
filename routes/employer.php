<?php

use App\Http\Controllers\Employer;
use App\Http\Controllers\EmployersController;
use App\Http\Controllers\Webhooks\MoyasarController;
use Illuminate\Support\Facades\Route;

Route::get('/employers', EmployersController::class)->name('employers');
Route::post('/webhooks/moyasar', MoyasarController::class)->middleware('throttle:60,1')->name('webhooks.moyasar');

// حساب الشركة: /employer
Route::prefix('employer')->name('employer.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('register', [Employer\AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [Employer\AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');
        Route::get('login', [Employer\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Employer\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    });

    Route::middleware(['auth', 'employer'])->group(function () {
        Route::post('logout', [Employer\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Employer\DashboardController::class)->name('dashboard');
        Route::get('jobs/create', [Employer\JobController::class, 'create'])->name('jobs.create');
        Route::post('jobs', [Employer\JobController::class, 'store'])->middleware('throttle:20,60')->name('jobs.store');
        Route::get('jobs/{job}/edit', [Employer\JobController::class, 'edit'])->name('jobs.edit');
        Route::put('jobs/{job}', [Employer\JobController::class, 'update'])->name('jobs.update');
        Route::post('jobs/{job}/close', [Employer\JobController::class, 'close'])->name('jobs.close');
        Route::get('company', [Employer\CompanyController::class, 'edit'])->name('company');
        Route::put('company', [Employer\CompanyController::class, 'update'])->name('company.update');
        Route::get('billing', [Employer\BillingController::class, 'index'])->name('billing');
        Route::post('billing/{plan:slug}', [Employer\BillingController::class, 'checkout'])->middleware('throttle:10,10')->name('checkout');
        Route::get('billing/{plan:slug}/wallet', [Employer\BillingController::class, 'wallet'])->name('wallet');
        Route::post('billing/{plan:slug}/wallet', [Employer\BillingController::class, 'walletSubmit'])->middleware('throttle:10,60')->name('wallet.submit');
        Route::get('payments/{payment}/return', [Employer\BillingController::class, 'return'])->name('payments.return');
    });
});
