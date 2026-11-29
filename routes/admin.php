<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

// لوحة التحكم: /admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->name('login.post');
    });

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // المحتوى (المدير والمحرر)
        Route::resource('jobs', Admin\JobController::class)->except('show');
        Route::post('jobs/{job}/duplicate', [Admin\JobController::class, 'duplicate'])->name('jobs.duplicate');
        Route::resource('posts', Admin\PostController::class)->except('show');
        Route::resource('pages', Admin\PageController::class)->except('show');
        Route::resource('companies', Admin\CompanyController::class)->except('show');
        Route::get('terms/{kind}', [Admin\TermController::class, 'index'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.index');
        Route::post('terms/{kind}', [Admin\TermController::class, 'store'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.store');
        Route::get('terms/{kind}/{id}/edit', [Admin\TermController::class, 'edit'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.edit');
        Route::put('terms/{kind}/{id}', [Admin\TermController::class, 'update'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.update');
        Route::delete('terms/{kind}/{id}', [Admin\TermController::class, 'destroy'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.destroy');

        // محلل السيو اللايف
        Route::post('seo/analyze', [Admin\SeoController::class, 'analyze'])->name('seo.analyze');
        Route::post('seo/slug', [Admin\SeoController::class, 'slug'])->name('seo.slug');

        // المدير بس
        Route::middleware('admin')->group(function () {
            Route::resource('redirects', Admin\RedirectController::class)->only(['index', 'store', 'destroy']);
            Route::resource('ads', Admin\AdSlotController::class)->only(['index', 'edit', 'update'])->parameters(['ads' => 'ad']);
            Route::resource('plans', Admin\PlanController::class)->only(['index', 'edit', 'update']);
            Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
        });
    });
});
