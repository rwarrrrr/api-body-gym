<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\MembershipPlanController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TrainerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
    ]);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/trainers/search', [TrainerController::class, 'search']);
Route::get('/membership-plans/search', [MembershipPlanController::class, 'search']);
Route::get('/members/search', [MemberController::class, 'search']);
Route::get('/members/with-subscriptions', [MemberController::class, 'withSubscriptions']);
Route::get('/members/{id}/subscriptions', [MemberController::class, 'subscriptions']);
Route::get('/subscriptions/search', [SubscriptionController::class, 'search']);
Route::get('/attendance/search', [AttendanceController::class, 'search']);

Route::apiResource('trainers', TrainerController::class);
Route::apiResource('membership-plans', MembershipPlanController::class);
Route::apiResource('members', MemberController::class);
Route::apiResource('subscriptions', SubscriptionController::class);
Route::apiResource('attendance', AttendanceController::class);
