<?php

use App\Http\Controllers\FeedbackController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('feedback')->middleware(['feedback.token', 'throttle:30,1'])->controller(FeedbackController::class)->group(function () {
    Route::get('embed-url', 'embedUrl');
    Route::post('/', 'store');
});
