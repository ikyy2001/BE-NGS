<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanySettingResource;
use App\Models\CompanySetting;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Cache;

class CompanySettingController extends Controller
{
    use ApiResponse;

    /**
     * Display the studio company & social settings.
     */
    public function index(Request $request): JsonResponse
    {
        // Cache a plain array: config/cache.php blocks unserializing objects.
        $data = Cache::remember(CompanySetting::CACHE_KEY, 3600, function () {
            $setting = CompanySetting::first() ?? new CompanySetting([
                'studio_name' => 'Nusa Garuda Studio',
                'tagline' => 'Creative Technology & Game Development Studio',
                'phone' => '+62 821-6275-7576',
                'whatsapp_number' => '6282162757576',
                'email' => 'info@nusagarudastudio.my.id',
                'address' => 'Depok - Bogor, Indonesia',
                'copyright_text' => 'Design By Nusa Garuda Studio',
            ]);

            return $setting->toArray();
        });

        $setting = (new CompanySetting)->forceFill($data);

        return $this->successResponse(new CompanySettingResource($setting));
    }
}
