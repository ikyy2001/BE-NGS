<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $fillable = [
        'number',
        'bug_report_id',
        'recipient_name',
        'achievement',
        'drive_url',
        'issued_at',
    ];

    protected $casts = ['issued_at' => 'date'];

    public function bugReport(): BelongsTo
    {
        return $this->belongsTo(BugReport::class);
    }

    protected function number(): Attribute
    {
        return Attribute::set(fn (string $value) => self::normalizeNumber($value));
    }

    /** Huruf besar/kecil dan spasi tidak memengaruhi pencocokan nomor. */
    public static function normalizeNumber(string $number): string
    {
        return Str::upper((string) preg_replace('/\s+/u', '', $number));
    }

    /** ID file dari link Drive; null untuk folder atau link lain. */
    public static function driveFileId(?string $url): ?string
    {
        $parts = parse_url((string) $url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'drive.google.com') {
            return null;
        }

        $path = $parts['path'] ?? '';

        if (preg_match('#^/file/(?:u/\d+/)?d/([\w-]{10,})(?:/|$)#', $path, $m)) {
            return $m[1];
        }

        if (in_array($path, ['/open', '/uc'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['id'] ?? null;

            return is_string($id) && preg_match('/^[\w-]{10,}$/', $id) ? $id : null;
        }

        return null;
    }
}
