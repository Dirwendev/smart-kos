<?php

use App\Http\Controllers\Api\CctvWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook CCTV/NVR (autentikasi via header X-Kos-Token)
Route::post('cctv/events', [CctvWebhookController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('api.cctv.events');
