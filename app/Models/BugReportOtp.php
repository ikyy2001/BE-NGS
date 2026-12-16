<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class BugReportOtp extends Model
{
    public const TTL_MINUTES = 20;

    public const MAX_ATTEMPTS = 5;

    public $timestamps = false;

    protected $fillable = ['bug_report_id', 'code_hash', 'expires_at', 'failed_attempts', 'created_at'];

    protected $casts = [
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /** Buat OTP baru (menggantikan yang lama) dan kembalikan kode plaintext. */
    public static function issueFor(BugReport $report): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $report->otps()->delete();
        $report->otps()->create([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'failed_attempts' => 0,
            'created_at' => now(),
        ]);

        return $code;
    }

    /** Valid selama belum expired dan belum terkunci; boleh dipakai berulang. */
    public static function verify(BugReport $report, string $code): bool
    {
        $otp = $report->otps()->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->failed_attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('failed_attempts');

            return false;
        }

        return true;
    }
}
