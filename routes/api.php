<?php

use App\Http\Controllers\Api\AccordionShowcaseController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\BugReportController;
use App\Http\Controllers\Api\BugReportTrackingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\JobVacancyController;
use App\Http\Controllers\Api\MediaCoverageController;
use App\Http\Controllers\Api\PopupBannerController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PricingPlanController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\TestimonialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public REST API Routes for Astro / React Frontend
|--------------------------------------------------------------------------
*/

Route::get('/settings', [CompanySettingController::class, 'index']);
Route::get('/popup-banners', [PopupBannerController::class, 'index']);
Route::get('/accordion-showcases', [AccordionShowcaseController::class, 'index']);
Route::get('/pricing-plans', [PricingPlanController::class, 'index']);
Route::get('/jobs', [JobVacancyController::class, 'index']);
Route::get('/jobs/{slug}', [JobVacancyController::class, 'show']);
Route::post('/jobs/apply', [JobVacancyController::class, 'apply'])->middleware('throttle:10,1');
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::get('/faqs', [FaqController::class, 'index']);
Route::get('/teams', [TeamController::class, 'index']);
Route::get('/gallery', [GalleryController::class, 'index']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/{slug}', [PostController::class, 'show']);
Route::get('/media', [MediaCoverageController::class, 'index']);
Route::get('/media/{slug}', [MediaCoverageController::class, 'show']);

Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:10,1');
Route::post('/quotes', [QuoteController::class, 'store'])->middleware('throttle:10,1');
Route::post('/bug-reports', [BugReportController::class, 'store'])->middleware('throttle:bug-reports');
Route::post('/bug-reports/otp', [BugReportTrackingController::class, 'requestOtp'])->middleware('throttle:bug-report-otp');
Route::post('/bug-reports/lookup', [BugReportTrackingController::class, 'lookup'])->middleware('throttle:bug-report-lookup');
Route::post('/certificates/verify', [CertificateController::class, 'verify'])->middleware('throttle:certificate-verify');
