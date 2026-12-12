<?php

use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClassMaterialController;
use App\Http\Controllers\Api\V1\ClassMemberController;
use App\Http\Controllers\Api\V1\ClassroomController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\NoteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\TelegramController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use App\Http\Controllers\Api\V1\WorkspaceTaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'laravel' => app()->version(),
    ]));

    Route::post('/telegram/webhook', [TelegramController::class, 'webhook']);

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        Route::get('/google/config', [AuthController::class, 'googleConfig']);
        Route::get('/google/redirect', [AuthController::class, 'googleRedirect']);
        Route::get('/google/callback', [AuthController::class, 'googleCallback']);
        Route::post('/google/exchange', [AuthController::class, 'googleExchange']);
        Route::post('/google/popup', [AuthController::class, 'googlePopup']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/complete-profile', [AuthController::class, 'completeProfile']);
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('user')->group(function () {
            Route::get('/profile', [ProfileController::class, 'show']);
            Route::put('/profile', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'updatePassword']);
            Route::get('/memberships', [ProfileController::class, 'memberships'])->middleware('profile.completed');
        });
    });

    Route::middleware(['auth:sanctum', 'profile.completed'])->group(function () {
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/search', [SearchController::class, 'index']);

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead']);
        });

        Route::prefix('telegram')->group(function () {
            Route::get('/status', [TelegramController::class, 'status']);
            Route::post('/link-token', [TelegramController::class, 'createLinkToken']);
            Route::put('/preferences', [TelegramController::class, 'updatePreferences']);
            Route::post('/test', [TelegramController::class, 'sendTest']);
            Route::delete('/disconnect', [TelegramController::class, 'disconnect']);
        });

        Route::prefix('classrooms')->group(function () {
            Route::get('/', [ClassroomController::class, 'index']);
            Route::post('/', [ClassroomController::class, 'store']);
            Route::get('/lookup', [ClassroomController::class, 'lookup']);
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
            Route::get('/{classroom}/groups', [WorkspaceController::class, 'classroomGroups']);
            Route::get('/{classroom}/schedules', [ClassroomController::class, 'schedules']);
            Route::post('/{classroom}/schedules/generate', [ClassroomController::class, 'generateSchedules']);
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
            Route::patch('/{schedule}/mode', [ScheduleController::class, 'updateMode']);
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

        Route::prefix('workspaces')->group(function () {
            Route::get('/', [WorkspaceController::class, 'index']);
            Route::post('/', [WorkspaceController::class, 'store']);
            Route::get('/{workspace}', [WorkspaceController::class, 'show']);
            Route::put('/{workspace}', [WorkspaceController::class, 'update']);
            Route::delete('/{workspace}', [WorkspaceController::class, 'destroy']);
            Route::get('/{workspace}/kanban', [WorkspaceController::class, 'kanban']);

            Route::get('/{workspace}/members', [WorkspaceController::class, 'members']);
            Route::get('/{workspace}/invitable-members', [WorkspaceController::class, 'invitableMembers']);
            Route::post('/{workspace}/members', [WorkspaceController::class, 'addMember']);
            Route::patch('/{workspace}/members/{user}', [WorkspaceController::class, 'updateMemberRole']);
            Route::delete('/{workspace}/members/{user}', [WorkspaceController::class, 'removeMember']);

            Route::post('/{workspace}/tasks', [WorkspaceTaskController::class, 'store']);
        });

        Route::prefix('workspace-tasks')->group(function () {
            Route::get('/{workspaceTask}', [WorkspaceTaskController::class, 'show']);
            Route::put('/{workspaceTask}', [WorkspaceTaskController::class, 'update']);
            Route::patch('/{workspaceTask}/status', [WorkspaceTaskController::class, 'updateStatus']);
            Route::delete('/{workspaceTask}', [WorkspaceTaskController::class, 'destroy']);
        });

        Route::prefix('notes')->group(function () {
            Route::get('/', [NoteController::class, 'index']);
            Route::post('/', [NoteController::class, 'store']);
            Route::get('/{note}', [NoteController::class, 'show']);
            Route::put('/{note}', [NoteController::class, 'update']);
            Route::delete('/{note}', [NoteController::class, 'destroy']);
            Route::post('/{note}/checklists', [NoteController::class, 'storeChecklist']);
        });

        Route::prefix('note-checklists')->group(function () {
            Route::patch('/{checklist}', [NoteController::class, 'updateChecklist']);
            Route::delete('/{checklist}', [NoteController::class, 'destroyChecklist']);
        });

        Route::prefix('attachments')->group(function () {
            Route::post('/', [AttachmentController::class, 'store']);
            Route::get('/{attachment}/download', [AttachmentController::class, 'download']);
            Route::delete('/{attachment}', [AttachmentController::class, 'destroy']);
        });
    });
});
