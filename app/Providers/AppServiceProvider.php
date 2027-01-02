<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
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
        $this->configureRateLimiting();

        // Implicitly grant 'Super Admin' role all permissions
        // Checks using can(), @can(), Gate::allows() return true
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
     * Configure layered rate limiting for public anti-spam protection.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('jastip-order', function (Request $request): array {
            $tooManyResponse = fn () => response(
                'Terlalu banyak percobaan pemesanan. Silakan tunggu beberapa saat lalu coba lagi.',
                429,
            );

            $limits = [
                Limit::perMinute(5)->by('order-ip-min:'.$request->ip())->response($tooManyResponse),
                Limit::perHour(10)->by('order-ip-hr:'.$request->ip())->response($tooManyResponse),
            ];

            $whatsapp = preg_replace('/\D+/', '', (string) $request->input('customer_whatsapp', ''));
            if ($whatsapp !== '') {
                $limits[] = Limit::perHour(5)->by('order-wa-hr:'.$whatsapp)->response($tooManyResponse);
            }

            return $limits;
        });

        RateLimiter::for('jastip-track', function (Request $request): Limit {
            return Limit::perMinute(15)
                ->by('track-ip-min:'.$request->ip())
                ->response(fn () => response(
                    'Terlalu banyak permintaan cek pesanan. Silakan tunggu 1 menit lalu coba lagi.',
                    429,
                ));
        });
    }
}
