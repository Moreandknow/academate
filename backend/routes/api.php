<?php

use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClassMaterialController;
use App\Http\Controllers\Api\V1\ClassMemberController;
use App\Http\Controllers\Api\V1\ClassroomController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'laravel' => app()->version(),
    ]));

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('user')->group(function () {
            Route::get('/profile', [ProfileController::class, 'show']);
            Route::put('/profile', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'updatePassword']);
            Route::get('/memberships', [ProfileController::class, 'memberships']);
        });

        Route::prefix('classrooms')->group(function () {
            Route::get('/', [ClassroomController::class, 'index']);
            Route::post('/', [ClassroomController::class, 'store']);
            Route::post('/join', [ClassroomController::class, 'join']);

            Route::get('/{classroom}', [ClassroomController::class, 'show']);
            Route::get('/{classroom}/summary', [ClassroomController::class, 'summary']);
            Route::put('/{classroom}', [ClassroomController::class, 'update']);
            Route::post('/{classroom}/regenerate-code', [ClassroomController::class, 'regenerateCode']);
            Route::patch('/{classroom}/archive', [ClassroomController::class, 'toggleArchive']);
            Route::delete('/{classroom}', [ClassroomController::class, 'destroy']);

            Route::get('/{classroom}/members', [ClassMemberController::class, 'index']);
            Route::patch('/{classroom}/members/{user}', [ClassMemberController::class, 'updateRole']);
            Route::delete('/{classroom}/members/{user}', [ClassMemberController::class, 'destroy']);

            Route::get('/{classroom}/materials', [ClassMaterialController::class, 'index']);
            Route::post('/{classroom}/materials', [ClassMaterialController::class, 'store']);

            Route::get('/{classroom}/assignments', [AssignmentController::class, 'classroomIndex']);
        });

        Route::prefix('materials')->group(function () {
            Route::post('/link', [ClassMaterialController::class, 'storeLink']);
            Route::get('/{material}/download', [ClassMaterialController::class, 'download']);
            Route::delete('/{material}', [ClassMaterialController::class, 'destroy']);
        });

        Route::prefix('schedules')->group(function () {
            Route::get('/calendar', [ScheduleController::class, 'calendar']);
            Route::get('/agenda', [ScheduleController::class, 'agenda']);
            Route::post('/', [ScheduleController::class, 'store']);
            Route::get('/{schedule}', [ScheduleController::class, 'show']);
            Route::put('/{schedule}', [ScheduleController::class, 'update']);
            Route::delete('/{schedule}', [ScheduleController::class, 'destroy']);
        });

        Route::prefix('assignments')->group(function () {
            Route::get('/', [AssignmentController::class, 'index']);
            Route::post('/', [AssignmentController::class, 'store']);
            Route::get('/{task}', [AssignmentController::class, 'show']);
            Route::put('/{task}', [AssignmentController::class, 'update']);
            Route::patch('/{task}/progress', [AssignmentController::class, 'updateProgress']);
            Route::delete('/{task}', [AssignmentController::class, 'destroy']);
        });
    });
});
