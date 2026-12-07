<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        $this->recordLastLogin();
    }

    /**
     * Store the last successful sign-in (without touching updated_at).
     */
    protected function recordLastLogin(): void
    {
        Event::listen(function (Login $event): void {
            if ($event->user instanceof User) {
                User::query()->whereKey($event->user->getAuthIdentifier())->toBase()->update(['last_login_at' => now()]);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Date::setLocale((string) config('app.locale'));

        // Short, stable names in polymorphic columns (audit_logs.subject_type)
        // instead of class names, which would break if a class moved.
        Relation::enforceMorphMap([
            'branch' => Branch::class,
            'clinic' => Clinic::class,
            'dental_chair' => DentalChair::class,
            'dental_room' => DentalRoom::class,
            'employee' => Employee::class,
            'equipment' => Equipment::class,
            'patient' => Patient::class,
            'role' => Role::class,
            'specialty' => Specialty::class,
            'user' => User::class,
        ]);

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
