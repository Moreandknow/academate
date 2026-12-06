<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use App\Models\WorkspaceMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ClassMemberController extends Controller
{
    public function index(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $roleFilter = $request->query('role', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = ClassMember::query()
            ->where('class_id', $classroom->id)
            ->with('user:id,name,nim,study_program,email,avatar_url')
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('joined_at');

        if (in_array($roleFilter, ['owner', 'member'], true)) {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        $members = $query->get();

        $workspaceMap = WorkspaceMember::query()
            ->whereIn('user_id', $members->pluck('user_id'))
            ->whereHas('workspace', fn ($q) => $q->where('class_id', $classroom->id))
            ->with('workspace:id,name')
            ->get()
            ->groupBy('user_id');

        $data = $members->map(function (ClassMember $member) use ($workspaceMap) {
            $user = $member->user;
            $groups = ($workspaceMap->get($member->user_id) ?? collect())
                ->map(fn (WorkspaceMember $wm) => [
                    'workspace_id' => $wm->workspace_id,
                    'name' => $wm->workspace?->name,
                    'role' => $wm->role,
                ])
                ->values();

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'nim' => $user->nim,
                'study_program' => $user->study_program,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'role' => $member->role,
                'joined_at' => $member->joined_at,
                'groups' => $groups,
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }

    public function updateRole(Request $request, Classroom $classroom, User $user): JsonResponse
    {
        Gate::authorize('manageMembers', $classroom);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['owner', 'member'])],
        ]);

        if ($user->id === $classroom->owner_id && $validated['role'] !== 'owner') {
            return response()->json([
                'message' => 'Pembuat utama kelas tidak dapat diturunkan perannya.',
            ], 422);
        }

        $membership = ClassMember::where('class_id', $classroom->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $membership->update(['role' => $validated['role']]);

        return response()->json([
            'message' => 'Peran anggota kelas berhasil diperbarui.',
            'data' => [
                'user_id' => $user->id,
                'role' => $membership->role,
            ],
        ]);
    }

    public function destroy(Request $request, Classroom $classroom, User $user): JsonResponse
    {
        $authUser = $request->user();
        $isSelfLeave = $authUser->id === $user->id;

        if ($user->id === $classroom->owner_id) {
            return response()->json([
                'message' => 'Ketua kelas utama tidak dapat dikeluarkan dari kelas.',
            ], 422);
        }

        if (! $isSelfLeave) {
            Gate::authorize('manageMembers', $classroom);
        } else {
            Gate::authorize('view', $classroom);
        }

        $deleted = ClassMember::where('class_id', $classroom->id)
            ->where('user_id', $user->id)
            ->delete();

        if (! $deleted) {
            return response()->json([
                'message' => 'Pengguna bukan anggota kelas ini.',
            ], 404);
        }

        return response()->json([
            'message' => $isSelfLeave ? 'Anda berhasil keluar dari kelas.' : 'Anggota berhasil dikeluarkan dari kelas.',
        ]);
    }
}
