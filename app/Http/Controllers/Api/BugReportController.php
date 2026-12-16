<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBugReportRequest;
use App\Models\BugReport;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class BugReportController extends Controller
{
    use ApiResponse;

    public function store(StoreBugReportRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['attachments', 'consent', '_hp']);
        $disk = Storage::disk(BugReport::DISK);
        $attachments = [];

        try {
            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store('bug-reports', BugReport::DISK);

                if ($path === false) {
                    throw new \RuntimeException('Gagal menyimpan lampiran bug report.');
                }

                $attachments[] = [
                    'path' => $path,
                    'name' => mb_substr($file->getClientOriginalName(), 0, 150),
                    'size' => $file->getSize(),
                ];
            }

            $report = BugReport::create($data + [
                'reference' => BugReport::generateReference(),
                'attachments' => $attachments ?: null,
                'status' => 'new',
            ]);
        } catch (\Throwable $e) {
            // Jangan tinggalkan file yatim kalau penyimpanan data gagal.
            $disk->delete(array_column($attachments, 'path'));

            throw $e;
        }

        // Hanya kode referensi yang dikembalikan; isi laporan tidak dipantulkan balik.
        return $this->successResponse(
            ['reference' => $report->reference],
            'Laporan berhasil dikirim.',
            201
        );
    }
}
