<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    use ApiResponse;

    /** POST dipakai karena nomor sertifikat boleh mengandung garis miring. */
    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['number' => ['required', 'string', 'max:100']]);

        $certificate = Certificate::with('bugReport')
            ->where('number', Certificate::normalizeNumber($data['number']))
            ->first();

        if (! $certificate) {
            return $this->errorResponse('Nomor sertifikat tidak terdaftar.', null, 404);
        }

        return $this->successResponse(new CertificateResource($certificate), 'Sertifikat valid.');
    }
}
