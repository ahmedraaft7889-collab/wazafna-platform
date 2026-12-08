<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

// لوحة التحكم: /admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    });

    Route::middleware(['auth', 'staff', 'admin.log'])->group(function () {
        // نبضة كل دقيقة والصفحة مفتوحة: عشان نعرف القعدة كانت قد إيه
        Route::post('activity/ping', fn () => response()->noContent())->name('activity.ping');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::post('media', [Admin\MediaController::class, 'store'])->middleware('throttle:60,1')->name('media.store');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // المحتوى (المدير والمحرر)
        Route::resource('jobs', Admin\JobController::class)->except('show');
        Route::post('jobs/{job}/approve', [Admin\JobController::class, 'approve'])->name('jobs.approve');
        Route::post('jobs/{job}/duplicate', [Admin\JobController::class, 'duplicate'])->name('jobs.duplicate');
        Route::resource('posts', Admin\PostController::class)->except('show');
        Route::resource('pages', Admin\PageController::class)->except('show');
        Route::resource('companies', Admin\CompanyController::class)->except('show');
        Route::get('terms/{kind}', [Admin\TermController::class, 'index'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.index');
        Route::post('terms/{kind}', [Admin\TermController::class, 'store'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.store');
        Route::get('terms/{kind}/{id}/edit', [Admin\TermController::class, 'edit'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.edit');
        Route::put('terms/{kind}/{id}', [Admin\TermController::class, 'update'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.update');
        Route::delete('terms/{kind}/{id}', [Admin\TermController::class, 'destroy'])->whereIn('kind', ['locations', 'categories', 'post-categories'])->name('terms.destroy');

        // السوشيال
        Route::get('social', [Admin\SocialController::class, 'index'])->name('social.index');
        Route::get('social/studio', [Admin\SocialController::class, 'studio'])->name('social.studio');
        Route::post('social/studio/{job}/ai/{kind}', [Admin\SocialController::class, 'studioAi'])->whereIn('kind', ['text'])->middleware('throttle:20,1')->name('social.studio.ai');
        Route::post('social/studio/{job}/bg/{source}', [Admin\SocialController::class, 'studioBg'])->whereIn('source', ['pixabay', 'cloudflare', 'pollinations'])->middleware('throttle:30,1')->name('social.studio.bg');
        Route::post('social/{post}/retry', [Admin\SocialController::class, 'retry'])->name('social.retry');
        Route::post('social/{post}/whatsapp/{action}', [Admin\SocialController::class, 'whatsapp'])->name('social.whatsapp');

        // محلل السيو اللايف
        Route::post('seo/analyze', [Admin\SeoController::class, 'analyze'])->name('seo.analyze');
        Route::post('seo/slug', [Admin\SeoController::class, 'slug'])->name('seo.slug');

        // المدير بس
        Route::middleware('admin')->group(function () {
            Route::post('subscribers/resend-all', [Admin\SubscriberController::class, 'resendAll'])->name('subscribers.resend-all');
            Route::post('subscribers/purge-stale', [Admin\SubscriberController::class, 'purgeStale'])->name('subscribers.purge-stale');
            Route::post('subscribers/{subscriber}/resend', [Admin\SubscriberController::class, 'resend'])->name('subscribers.resend');
            Route::resource('subscribers', Admin\SubscriberController::class)->only(['index', 'destroy']);
            Route::resource('newsletters', Admin\NewsletterController::class)->except('show');
            Route::post('newsletters/{newsletter}/test', [Admin\NewsletterController::class, 'test'])->name('newsletters.test');
            Route::post('newsletters/{newsletter}/send', [Admin\NewsletterController::class, 'send'])->name('newsletters.send');
            Route::post('newsletters/{newsletter}/cancel', [Admin\NewsletterController::class, 'cancel'])->name('newsletters.cancel');
            Route::get('social/settings', [Admin\SocialSettingsController::class, 'edit'])->name('social.settings');
            Route::put('social/settings', [Admin\SocialSettingsController::class, 'update'])->name('social.settings.update');
            Route::post('social/settings/check/{network}', [Admin\SocialSettingsController::class, 'check'])->whereIn('network', ['telegram', 'facebook', 'whatsapp'])->name('social.settings.check');
            Route::get('mail/settings', [Admin\MailSettingsController::class, 'edit'])->name('mail.settings');
            Route::put('mail/settings', [Admin\MailSettingsController::class, 'update'])->name('mail.settings.update');
            Route::post('mail/settings/test', [Admin\MailSettingsController::class, 'test'])->middleware('throttle:5,10')->name('mail.settings.test');
            Route::resource('redirects', Admin\RedirectController::class)->only(['index', 'store', 'destroy']);
            Route::get('ads/report', [Admin\AdSlotController::class, 'report'])->name('ads.report');
            Route::resource('ads', Admin\AdSlotController::class)->only(['index', 'edit', 'update'])->parameters(['ads' => 'ad']);
            Route::resource('plans', Admin\PlanController::class)->only(['index', 'edit', 'update']);
            Route::get('billing', [Admin\BillingController::class, 'index'])->name('billing.index');
            Route::get('billing/payments/{payment}/receipt', [Admin\BillingController::class, 'receipt'])->name('billing.receipt');
            Route::post('billing/payments/{payment}/review', [Admin\BillingController::class, 'review'])->name('billing.review');
            Route::post('billing/payments/{payment}/refresh', [Admin\BillingController::class, 'refresh'])->name('billing.refresh');
            Route::post('companies/{company}/plan', [Admin\BillingController::class, 'assign'])->name('companies.plan');
            Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
            // سيرش كونسول وأناليتكس
            Route::get('search-console', [Admin\GoogleController::class, 'searchConsole'])->name('google.gsc');
            Route::get('analytics', [Admin\GoogleController::class, 'analytics'])->name('google.ga');
            Route::get('keywords', [Admin\KeywordsController::class, 'index'])->name('keywords');
            Route::post('keywords/refresh', [Admin\KeywordsController::class, 'refresh'])->middleware('throttle:3,10')->name('keywords.refresh');
            Route::post('google/refresh', [Admin\GoogleController::class, 'refresh'])->middleware('throttle:6,10')->name('google.refresh');
            Route::get('google/settings', [Admin\GoogleController::class, 'edit'])->name('google.settings');
            Route::put('google/settings', [Admin\GoogleController::class, 'update'])->name('google.settings.update');
            // سجل النشاط: عرض بس، مفيش مسح ولا تعديل
            Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity.index');
            Route::get('activity/{visit}', [Admin\ActivityController::class, 'show'])->whereNumber('visit')->name('activity.show');
        });
    });
});
