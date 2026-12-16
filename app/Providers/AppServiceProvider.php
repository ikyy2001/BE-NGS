<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureBugReportRateLimit();

        if (
            $this->app->environment('production') ||
            str_starts_with(config('app.url'), 'https://') ||
            request()->header('X-Forwarded-Proto') === 'https' ||
            request()->server('HTTPS') === 'on'
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS', 'on');
        }
    }

    /**
     * Anti-spam form bug bounty. Batas IP menghitung semua percobaan; batas email
     * dan batas total hanya menghitung laporan yang benar-benar tersimpan.
     */
    private function configureBugReportRateLimit(): void
    {
        RateLimiter::for('bug-reports', function (Request $request) {
            $tooMany = fn (string $message) => fn (Request $request, array $headers) => response()->json([
                'success' => false,
                'message' => $message,
            ], 429, $headers);

            $saved = fn ($response) => $response->getStatusCode() === 201;
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(5)->by('minute:'.$request->ip())
                    ->response($tooMany('Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.')),
                Limit::perDay(30)->by('day:'.$request->ip())
                    ->response($tooMany('Batas percobaan harian tercapai. Silakan coba lagi besok.')),
                Limit::perDay(5)->by('email:'.$email)->after($saved)
                    ->response($tooMany('Email ini sudah mengirim 5 laporan hari ini. Silakan coba lagi besok.')),
                // Pengaman terakhir kalau spammer berganti-ganti IP dan email.
                Limit::perHour(30)->by('global')->after($saved)
                    ->response($tooMany('Form sedang menerima terlalu banyak laporan. Coba lagi dalam 1 jam.')),
            ];
        });
    }
}
