<?php

use App\Http\Controllers\Bamboo\PublicApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//    return $request->user();
//});

/*
|--------------------------------------------------------------------------
| Bamboo Public API v1 (Static Website & External Consumer Endpoints)
|--------------------------------------------------------------------------
| Read-only site metadata, menu catalog, and table reservation booking.
| CORS origin restricted via PUBLIC_SITE_ORIGINS (.env).
| Excluded from CSRF session validation.
|--------------------------------------------------------------------------
*/
Route::prefix('public/v1')->group(function () {
    Route::options('{any}', [PublicApiController::class, 'options'])->where('any', '.*');
    Route::get('/site', [PublicApiController::class, 'site'])->name('bamboo.api.public.site');
    Route::get('/menu', [PublicApiController::class, 'menu'])->name('bamboo.api.public.menu');
    Route::post('/reservation', [PublicApiController::class, 'reservation'])->name('bamboo.api.public.reservation');
});
