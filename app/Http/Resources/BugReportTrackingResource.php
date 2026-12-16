<?php

namespace App\Http\Resources;

use App\Models\BugReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BugReport */
class BugReportTrackingResource extends JsonResource
{
    /** admin_notes, phone, dan path file internal sengaja tidak disertakan. */
    public function toArray(Request $request): array
    {
        $certificate = $this->status === 'rewarded' && $this->certificate_url;

        return [
            'reference' => $this->reference,
            'title' => $this->title,
            'scope' => $this->scope,
            'scope_label' => BugReport::SCOPES[$this->scope] ?? $this->scope,
            'severity' => $this->severity,
            'severity_label' => BugReport::SEVERITIES[$this->severity] ?? $this->severity,
            'status' => $this->status,
            'status_label' => BugReport::STATUSES[$this->status] ?? $this->status,
            'vulnerable_path' => $this->vulnerable_path,
            'description' => $this->description,
            'impact' => $this->impact,
            'recommendation' => $this->recommendation,
            'attachments' => collect($this->attachments ?? [])
                ->map(fn ($f) => ['name' => $f['name'] ?? 'lampiran', 'size' => $f['size'] ?? null])
                ->values(),
            'timeline' => $this->statusLogs->map(fn ($log) => [
                'status' => $log->status,
                'label' => BugReport::STATUSES[$log->status] ?? $log->status,
                'at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'certificate_url' => $certificate ? $this->certificate_url : null,
            'certificate_issued_at' => $certificate ? $this->certificate_issued_at?->toIso8601String() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
