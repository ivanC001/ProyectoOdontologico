<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * HTTP status codes rendered with the application's error page.
     */
    private const ERROR_PAGE_STATUSES = [403, 404, 429, 500, 503];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureErrorPages();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Date::setLocale((string) config('app.locale'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Render HTTP errors with the Spanish Inertia error page.
     *
     * - 500 keeps Laravel's detailed page only while APP_DEBUG is enabled
     *   (never in production), so stack traces are never shown to users.
     * - 419 (expired session / CSRF token) sends the user back with a notice.
     * - JSON requests keep Laravel's default JSON responses.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $request = $response->request;

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return null;
            }

            $status = $response->statusCode();

            if ($status === 419) {
                Inertia::flash('toast', [
                    'type' => 'warning',
                    'message' => 'Tu sesión expiró. Vuelve a intentarlo.',
                ]);

                return back();
            }

            if ($status === 500 && config('app.debug')) {
                return null;
            }

            if (in_array($status, self::ERROR_PAGE_STATUSES, true)) {
                return $response
                    ->render('error', ['status' => $status])
                    ->withSharedData();
            }

            return null;
        });
    }
}
