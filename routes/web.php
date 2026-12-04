<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdStatController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\ReelJobsController;
use App\Http\Controllers\SeoFilesController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// الوظائف: /jobs  ،  /jobs/riyadh  ،  /jobs/riyadh/education  ،  /jobs/riyadh/arabic-teacher-10405
// نسخ Markdown للذكاء الاصطناعي (لازم قبل روابط الصفحات العادية)
Route::get('/jobs/{place}/{job}.md', [\App\Http\Controllers\GeoController::class, 'jobMd'])
    ->where(['place' => '[a-z0-9-]+', 'job' => '([a-z0-9-]+-)?[0-9]+'])->name('jobs.md');
Route::get('/blog/{slug}.md', [\App\Http\Controllers\GeoController::class, 'postMd'])->where('slug', '[a-z0-9-]+')->name('blog.md');
Route::get('/jobs-stats.md', [\App\Http\Controllers\GeoController::class, 'statsMd'])->name('stats.md');
Route::get('/jobs-stats', [\App\Http\Controllers\GeoController::class, 'stats'])->name('stats');
Route::get('/cv-builder', [ToolController::class, 'cvBuilder'])->name('tools.cv');
Route::get('/end-of-service', [ToolController::class, 'endOfService'])->name('tools.eos');
Route::get('/salaries', [ToolController::class, 'salaries'])->name('tools.salaries');

Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{place}', [JobController::class, 'place'])->where('place', '[a-z0-9-]+')->name('jobs.place');
Route::get('/jobs/{place}/{job}', [JobController::class, 'show'])
    ->where(['place' => '[a-z0-9-]+', 'job' => '([a-z0-9-]+-)?[0-9]+'])->name('jobs.show');
Route::get('/jobs/{place}/{field}', [JobController::class, 'placeField'])
    ->where(['place' => '[a-z0-9-]+', 'field' => '[a-z0-9-]*[a-z]'])->name('jobs.place.field');
Route::get('/field/{field}', [JobController::class, 'field'])->where('field', '[a-z0-9-]+')->name('jobs.field');

Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/companies/{slug}', [CompanyController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('companies.show');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');

// حسابات الموقع: باحث عن عمل أو شركة
Route::middleware('guest')->group(function () {
    Route::get('/login', [AccountController::class, 'showLogin'])->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:20,1')->name('login.post');
    Route::get('/register', [AccountController::class, 'showRegister'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:10,10')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:10,10')->name('account.password');
    Route::post('/account/jobs/{job}/save', [AccountController::class, 'toggleSave'])->middleware('throttle:60,1')->name('account.jobs.save');
    Route::post('/account/jobs/{job}/apply', [AccountController::class, 'toggleApply'])->middleware('throttle:60,1')->name('account.jobs.apply');
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
});

// فورم صفحة تواصل معنا (الصفحة نفسها من جدول pages)
Route::post('/contact', [ContactController::class, 'send'])->middleware('throttle:5,10')->name('contact.send');

// تنبيهات الوظايف والنشرة البريدية
Route::get('/alerts', [AlertController::class, 'create'])->name('alerts.create');
Route::post('/alerts', [AlertController::class, 'store'])->middleware('throttle:10,10')->name('alerts.store');
Route::get('/alerts/confirm/{token}', [AlertController::class, 'confirm'])->where('token', '[A-Za-z0-9]+')->name('alerts.confirm');
Route::get('/alerts/manage/{token}', [AlertController::class, 'edit'])->where('token', '[A-Za-z0-9]+')->name('alerts.edit');
Route::put('/alerts/manage/{token}', [AlertController::class, 'update'])->where('token', '[A-Za-z0-9]+')->name('alerts.update');
Route::get('/alerts/unsubscribe/{token}', [AlertController::class, 'unsubscribePage'])->where('token', '[A-Za-z0-9]+')->name('alerts.unsubscribe');
Route::post('/alerts/unsubscribe/{token}', [AlertController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]+')->name('alerts.unsubscribe.do');

// عدّاد مشاهدات وضغطات الإعلانات (sendBeacon من المتصفح)
Route::post('/ad-event', AdStatController::class)->middleware('throttle:120,1')->name('ads.event');

// السيو والذكاء الاصطناعي
Route::get('/robots.txt', [SeoFilesController::class, 'robots']);
Route::get('/llms.txt', [SeoFilesController::class, 'llms']);
Route::get('/llms-full.txt', [\App\Http\Controllers\GeoController::class, 'llmsFull']);
Route::get('/{key}.txt', [\App\Http\Controllers\GeoController::class, 'indexNowKey'])->where('key', '[a-f0-9]{32}');
Route::get('/ads.txt', [SeoFilesController::class, 'ads']);
Route::get('/feed', [SeoFilesController::class, 'feed']);
Route::get('/sitemap.xml', [SeoFilesController::class, 'index']);
Route::get('/sitemap-{section}.xml', [SeoFilesController::class, 'section'])->where('section', '[a-z]+');

// متوافق مع ريبو wazafna-reels
Route::get('/wp-json/wazafna/v1/reel-jobs', ReelJobsController::class);

require __DIR__.'/admin.php';
require __DIR__.'/employer.php';

// صفحات ثابتة + تحويلات الروابط القديمة
Route::fallback(FallbackController::class);
