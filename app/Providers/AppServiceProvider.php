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
        $this->configureBugReportTrackingRateLimit();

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

    private function configureBugReportTrackingRateLimit(): void
    {
        $tooMany = fn () => fn (Request $request, array $headers) => response()->json([
            'success' => false,
            'message' => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.',
        ], 429, $headers);

        RateLimiter::for('bug-report-otp', function (Request $request) use ($tooMany) {
            $key = Str::lower((string) $request->input('email')).'|'.Str::upper((string) $request->input('reference'));

            return [
                Limit::perMinutes(10, 3)->by('otp-target:'.$key)->response($tooMany()),
                Limit::perHour(10)->by('otp-ip:'.$request->ip())->response($tooMany()),
            ];
        });

        RateLimiter::for('bug-report-lookup', fn (Request $request) => [
            Limit::perMinute(10)->by('lookup-ip:'.$request->ip())->response($tooMany()),
        ]);

        RateLimiter::for('certificate-verify', fn (Request $request) => [
            Limit::perMinute(10)->by('certificate-ip:'.$request->ip())->response($tooMany()),
        ]);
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
