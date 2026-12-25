<?php

namespace App\Http\Resources;

use App\Models\BugReport;
use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Certificate */
class CertificateResource extends JsonResource
{
    /** Data publik: email, telepon, judul, dan isi celah sengaja tidak disertakan. */
    public function toArray(Request $request): array
    {
        $report = $this->bugReport;

        return [
            'number' => $this->number,
            'recipient_name' => $this->recipient_name,
            'achievement' => $this->achievement,
            'issued_at' => $this->issued_at?->toDateString(),
            'drive_url' => $this->drive_url,
            'drive_file_id' => Certificate::driveFileId($this->drive_url),
            'bug_bounty' => $report ? [
                'reference' => $report->reference,
                'scope_label' => BugReport::SCOPES[$report->scope] ?? $report->scope,
                'severity_label' => BugReport::SEVERITIES[$report->severity] ?? $report->severity,
            ] : null,
        ];
    }
}
