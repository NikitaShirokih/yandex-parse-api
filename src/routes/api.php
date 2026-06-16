<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ParseController;
use App\Http\Controllers\Api\InternalController;
use App\Http\Middleware\InternalTokenMiddleware;
use Illuminate\Support\Facades\Route;

// Публичные маршруты
Route::post("login", [AuthController::class, "login"]);

// Защищённые маршруты
Route::middleware("auth:sanctum")->group(function () {
    Route::post("logout", [AuthController::class, "logout"]);
    Route::get("me",      [AuthController::class, "me"]);

    Route::apiResource("organizations", OrganizationController::class);
    Route::get("organizations/{organization}/reviews", [ReviewController::class, "index"]);
    Route::post("organizations/{organization}/parse",  [ParseController::class, "dispatch"]);
});

// Внутренние маршруты (только для парсера)
Route::middleware(InternalTokenMiddleware::class)->group(function () {
    Route::post("internal/organizations/{organization}/reviews", [InternalController::class, "storeReviews"]);
    Route::post("internal/organizations/{organization}/parse",   [ParseController::class, "internalDispatch"]);
});
