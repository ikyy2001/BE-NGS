<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BugReportTrackingResource;
use App\Mail\BugReportOtpMail;
use App\Models\BugReport;
use App\Models\BugReportOtp;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BugReportTrackingController extends Controller
{
    use ApiResponse;

    public function requestOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reference' => ['required', 'string', 'max:20'],
        ]);

        $report = $this->findReport($data['email'], $data['reference']);

        if ($report) {
            $code = BugReportOtp::issueFor($report);
            Mail::to($report->email)->send(new BugReportOtpMail($code, $report->reference));
        }

        // Respons selalu sama agar kode laporan/email tidak bisa ditebak.
        return $this->successResponse(
            ['expires_in_minutes' => BugReportOtp::TTL_MINUTES],
            'Jika data cocok, kode OTP telah dikirim ke email pelapor.'
        );
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reference' => ['required', 'string', 'max:20'],
            'otp' => ['required', 'string', 'digits:6'],
        ]);

        $report = $this->findReport($data['email'], $data['reference']);

        if (! $report || ! BugReportOtp::verify($report, $data['otp'])) {
            return $this->errorResponse('Data atau kode OTP tidak valid atau sudah kedaluwarsa.', null, 403);
        }

        return $this->successResponse(
            new BugReportTrackingResource($report->load('statusLogs')),
            'Detail laporan.'
        );
    }

    private function findReport(string $email, string $reference): ?BugReport
    {
        return BugReport::where('reference', Str::upper(trim($reference)))
            ->whereRaw('lower(email) = ?', [Str::lower(trim($email))])
            ->first();
    }
}
