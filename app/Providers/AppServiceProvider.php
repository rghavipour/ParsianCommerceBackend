<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Text\PersianNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        $this->configureRateLimiters();
        $this->configureDocumentationGate();
    }

    /**
     * Configure domain rate limiters matching Api-spec.md §2.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('otp-request', function (Request $request): array {
            $mobile = PersianNormalizer::normalizeMobile($request->input('mobile')) ?? $request->ip();
            $perMinute = (int) config('parsian.otp.max_per_minute', 1);
            $perHourMobile = (int) config('parsian.otp.max_per_hour_mobile', 5);
            $perHourIp = (int) config('parsian.otp.max_per_hour_ip', 20);

            return [
                Limit::perMinute($perMinute)->by('otp-cooldown:'.$mobile),
                Limit::perHour($perHourMobile)->by('otp-mobile-hour:'.$mobile),
                Limit::perHour($perHourIp)->by('otp-ip-hour:'.$request->ip()),
            ];
        });

        RateLimiter::for('api-public', function (Request $request): Limit {
            return Limit::perMinute(60)->by('public-ip:'.$request->ip());
        });

        RateLimiter::for('api-authenticated', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(120)->by($key);
        });
    }

    /**
     * Allow Scramble OpenAPI documentation access in local/testing and for active staff.
     */
    private function configureDocumentationGate(): void
    {
        Gate::define('viewApiDocs', function (?User $user = null): bool {
            if (app()->environment(['local', 'testing'])) {
                return true;
            }

            return $user !== null && $user->is_active && ($user->role?->isStaff() ?? false);
        });
    }
}
