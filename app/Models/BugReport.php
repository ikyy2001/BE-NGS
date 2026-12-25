<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BugReport extends Model
{
    /** Lampiran disimpan di disk privat: tidak bisa diakses lewat URL publik. */
    public const DISK = 'local';

    public const SCOPES = [
        'lapaktifikasi' => 'Lapaktifikasi',
        'playkit' => 'Playkit',
        'kemudi-lms' => 'KEMUDI LMS',
        'sinusa' => 'SINUSA',
    ];

    public const SEVERITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'new' => 'Baru',
        'triaging' => 'Sedang Diverifikasi',
        'valid' => 'Valid',
        'fixed' => 'Sudah Diperbaiki',
        'rewarded' => 'Sertifikat Terkirim',
        'duplicate' => 'Duplikat',
        'invalid' => 'Tidak Valid',
    ];

    protected $fillable = [
        'reference',
        'name',
        'email',
        'phone',
        'title',
        'scope',
        'severity',
        'vulnerable_path',
        'description',
        'impact',
        'recommendation',
        'attachments',
        'status',
        'admin_notes',
        'certificate_url',
        'certificate_issued_at',
    ];

    protected $casts = [
        'attachments' => 'array',
        'certificate_issued_at' => 'datetime',
    ];

    public function otps(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BugReportOtp::class);
    }

    public function certificate(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function statusLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BugReportStatusLog::class)->orderBy('id');
    }

    protected static function booted(): void
    {
        static::created(fn (BugReport $r) => $r->statusLogs()->create(['status' => $r->status ?? 'new', 'created_at' => now()]));

        static::updated(function (BugReport $r) {
            if ($r->wasChanged('status')) {
                $r->statusLogs()->create(['status' => $r->status, 'created_at' => now()]);
            }
        });

        static::deleted(function (BugReport $report) {
            foreach ($report->attachments ?? [] as $file) {
                Storage::disk(self::DISK)->delete($file['path']);
            }
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'NGS-BB-'.Str::upper(Str::random(8));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
