<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', 'unique:users,nim'],
            'study_program' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'timezone' => ['nullable', 'string', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'nim' => $validated['nim'],
            'study_program' => $validated['study_program'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'timezone' => $validated['timezone'] ?? 'Asia/Jakarta',
            'password_changed_at' => now(),
        ]);

        $token = $user->createToken($validated['device_name'] ?? 'desktop-web')->plainTextToken;

        $this->recordAuthLog($request, 'login', $user->email, $user->id);

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => $user->fresh(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            $this->recordAuthLog($request, 'failed_login', $validated['email'], $user?->id);

            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak valid.'],
            ]);
        }

        $expiresAt = ! empty($validated['remember']) ? now()->addDays(30) : now()->addDays(7);
        $token = $user->createToken(
            $validated['device_name'] ?? 'desktop-web',
            ['*'],
            $expiresAt
        )->plainTextToken;

        $this->recordAuthLog($request, 'login', $user->email, $user->id);

        return response()->json([
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $user->load('telegramConnection'),
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        $this->recordAuthLog($request, 'logout', $user->email, $user->id);

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->load('telegramConnection'),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json([
                'message' => 'Jika email terdaftar, tautan pemulihan kata sandi telah dikirim.',
            ]);
        }

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Tautan pemulihan kata sandi berhasil dibuat.',
            'data' => app()->environment(['local', 'testing']) ? ['reset_token' => $plainToken] : null,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'exists:users,email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            throw ValidationException::withMessages([
                'token' => ['Token pemulihan tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        if ($record->created_at && now()->parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            throw ValidationException::withMessages([
                'token' => ['Token pemulihan sudah kedaluwarsa.'],
            ]);
        }

        $user = User::where('email', $validated['email'])->firstOrFail();

        $user->update([
            'password' => $validated['password'],
            'password_changed_at' => now(),
        ]);

        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        $this->recordAuthLog($request, 'password_reset', $user->email, $user->id);

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk kembali.',
        ]);
    }

    private function recordAuthLog(Request $request, string $event, string $email, ?int $userId): void
    {
        AuthLog::create([
            'user_id' => $userId,
            'email' => $email,
            'event' => $event,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'created_at' => now(),
        ]);
    }
}
