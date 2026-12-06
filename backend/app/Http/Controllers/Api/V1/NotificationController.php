<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['nullable', Rule::in(['all', 'tenggat', 'kelas', 'kelompok', 'sistem'])],
            'unread_only' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $category = $request->query('category', 'all');
        $unreadOnly = $request->boolean('unread_only');

        $query = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        if ($unreadOnly) {
            $query->where('is_read', false);
        }

        $notifications = $query->limit(50)->get();

        $unreadAll = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->get(['id', 'category']);

        return response()->json([
            'data' => $notifications,
            'unread_count' => $unreadAll->count(),
            'counts' => [
                'all' => $unreadAll->count(),
                'tenggat' => $unreadAll->where('category', 'tenggat')->count(),
                'kelas' => $unreadAll->where('category', 'kelas')->count(),
                'kelompok' => $unreadAll->where('category', 'kelompok')->count(),
                'sistem' => $unreadAll->where('category', 'sistem')->count(),
            ],
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data' => $notification->fresh(),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $updated = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'data' => ['updated_count' => $updated],
        ]);
    }
}
