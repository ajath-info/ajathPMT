<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->appendToGroup('web', \App\Http\Middleware\RewriteCleanUrls::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() !== 419) {
                return $response;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session expired. Please refresh the page and try again.',
                ], 419);
            }

            if ($request->is('logout')) {
                if (!\Illuminate\Support\Facades\Auth::check()) {
                    return redirect()->route('login')->with('status', 'You have been logged out.');
                }

                $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');
                $originHost = $origin ? strtolower((string) parse_url($origin, PHP_URL_HOST)) : '';
                $requestHost = strtolower((string) $request->getHost());

                if ($originHost !== '' && $originHost === $requestHost) {
                    \Illuminate\Support\Facades\Auth::logout();
                    if ($request->hasSession()) {
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                    }

                    return redirect()->route('login')->with('status', 'You have been logged out.');
                }

                return redirect()->route('logout.confirm');
            }

            if ($request->is('login', 'register', 'forgot_password', 'forgot-password', 'reset-password*')) {
                return redirect()->route('login')
                    ->with('error', 'Your session expired after being idle. Please sign in again.');
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Your session expired. Please try again.');
        });
    })->create();
