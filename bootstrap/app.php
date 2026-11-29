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
        ]);
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('employer*') ? '/employer/login' : '/admin/login');
        $middleware->redirectUsersTo(fn (Request $r) => $r->user()?->isStaff() ? '/admin' : ($r->user()?->isEmployer() ? '/employer' : '/'));
        // Moyasar بيبعت الإشعار من برا، من غير CSRF
        $middleware->preventRequestForgery(except: ['webhooks/*', 'alerts/unsubscribe/*', 'ad-event']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
