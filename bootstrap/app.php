<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'staff' => \App\Http\Middleware\EnsureStaff::class,
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'employer' => \App\Http\Middleware\EnsureEmployer::class,
            'admin.log' => \App\Http\Middleware\LogAdminActivity::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('admin*') ? '/admin/login' : '/login');
        $middleware->redirectUsersTo(fn (Request $r) => $r->user()?->isStaff() ? '/admin' : ($r->user()?->isEmployer() ? '/employer' : '/account'));
        $middleware->web(append: [
            \App\Http\Middleware\MarkLoggedIn::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        // Moyasar بيبعت الإشعار من برا، من غير CSRF.
        // فورم التنبيهات والتواصل في صفحات عامة ممكن Cloudflare يكاشها بتوكن زائر تاني، فمن غير CSRF (عليهم throttle و honeypot)
        $middleware->preventRequestForgery(except: ['webhooks/*', 'alerts/unsubscribe/*', 'ad-event', 'alerts', 'contact']);
        $middleware->encryptCookies(except: [\App\Http\Middleware\MarkLoggedIn::COOKIE]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
