<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('telegramConnection')->withAuthAttributes();

        return response()->json([
            'data' => $user,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nim' => [
                blank($user->nim) ? 'required' : 'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('users', 'nim')->ignore($user->id),
            ],
            'study_program' => [
                blank($user->study_program) ? 'required' : 'sometimes',
                'required',
                'string',
                'max:100',
            ],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'timezone' => ['sometimes', 'required', 'string', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'avatar_url' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => $user->fresh()->load('telegramConnection')->withAuthAttributes(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasExistingPassword = filled($user->password);

        if ($hasExistingPassword) {
            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
            ]);

            if (! Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Kata sandi saat ini tidak sesuai.'],
                ]);
            }
        } else {
            $validated = $request->validate([
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'password_changed_at' => now(),
        ]);

        AuthLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'event' => 'password_reset',
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => $hasExistingPassword ? 'Kata sandi berhasil diperbarui.' : 'Kata sandi berhasil dibuat.',
            'data' => [
                'password_changed_at' => $user->password_changed_at?->toISOString(),
                'has_password' => true,
            ],
        ]);
    }

    public function memberships(Request $request): JsonResponse
    {
        $user = $request->user();

        $classes = $user->classes()
            ->select(['classes.id', 'classes.name', 'classes.class_code', 'classes.semester'])
            ->get()
            ->map(fn ($classroom) => [
                'class_id' => $classroom->id,
                'name' => $classroom->name,
                'class_code' => $classroom->class_code,
                'semester' => $classroom->semester,
                'role' => $classroom->pivot->role,
                'is_archived' => (bool) $classroom->pivot->is_archived,
                'joined_at' => $classroom->pivot->joined_at,
            ]);

        $workspaces = $user->workspaces()
            ->select(['workspaces.id', 'workspaces.class_id', 'workspaces.name', 'workspaces.is_private'])
            ->get()
            ->map(fn ($workspace) => [
                'workspace_id' => $workspace->id,
                'class_id' => $workspace->class_id,
                'name' => $workspace->name,
                'is_private' => (bool) $workspace->is_private,
                'role' => $workspace->pivot->role,
                'joined_at' => $workspace->pivot->joined_at,
            ]);

        return response()->json([
            'data' => [
                'classes' => $classes,
                'workspaces' => $workspaces,
            ],
        ]);
    }
}
