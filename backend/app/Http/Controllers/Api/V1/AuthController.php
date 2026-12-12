<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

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
                'user' => $user->fresh()->withAuthAttributes(),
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

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $this->recordAuthLog($request, 'failed_login', $email, null);

            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak valid.'],
            ]);
        }

        if (! $user->password) {
            $this->recordAuthLog($request, 'failed_login', $email, $user->id);

            throw ValidationException::withMessages([
                'email' => ['Akun ini terdaftar melalui Google dan belum memiliki kata sandi. Silakan masuk menggunakan Google atau atur kata sandi di Pengaturan.'],
            ]);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            $this->recordAuthLog($request, 'failed_login', $email, $user->id);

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
                'user' => $user->load('telegramConnection')->withAuthAttributes(),
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
            ],
        ]);
    }

    public function googleConfig(): JsonResponse
    {
        $clientId = config('services.google.client_id');
        $enabled = filled($clientId) && filled(config('services.google.client_secret'));

        return response()->json([
            'data' => [
                'enabled' => $enabled,
                'client_id' => $enabled ? (string) $clientId : null,
            ],
        ]);
    }

    public function googleRedirect(Request $request): RedirectResponse
    {
        $source = $request->query('source') === 'register' ? 'register' : 'login';
        $remember = $request->boolean('remember', true);

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->away($this->frontendRedirectUrl($source, [
                'google_error' => 'not_configured',
            ]));
        }

        $state = Str::random(40);
        Cache::put("google_oauth_state:{$state}", [
            'source' => $source,
            'remember' => $remember,
        ], now()->addMinutes(10));

        $targetUrl = Socialite::driver('google')
            ->stateless()
            ->with([
                'state' => $state,
                'prompt' => 'select_account',
            ])
            ->redirect()
            ->getTargetUrl();

        return redirect()->away($targetUrl);
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $stateData = $state !== '' ? Cache::pull("google_oauth_state:{$state}") : null;
        $source = is_array($stateData) && ($stateData['source'] ?? '') === 'register' ? 'register' : 'login';

        if ($request->filled('error')) {
            return redirect()->away($this->frontendRedirectUrl($source, [
                'google_error' => 'cancelled',
            ]));
        }

        if (! is_array($stateData)) {
            return redirect()->away($this->frontendRedirectUrl($source, [
                'google_error' => 'invalid_state',
            ]));
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (Throwable) {
            return redirect()->away($this->frontendRedirectUrl($source, [
                'google_error' => 'oauth_failed',
            ]));
        }

        $resolved = $this->resolveOrCreateGoogleUser($googleUser);
        if (isset($resolved['error'])) {
            return redirect()->away($this->frontendRedirectUrl($source, [
                'google_error' => $resolved['error'],
            ]));
        }

        $exchangeCode = Str::random(64);
        Cache::put("google_oauth_exchange:{$exchangeCode}", [
            'user_id' => $resolved['user']->id,
            'remember' => (bool) ($stateData['remember'] ?? true),
            'is_new_user' => $resolved['is_new_user'],
        ], now()->addMinutes(3));

        return redirect()->away($this->frontendRedirectUrl('auth/google/callback', [
            'code' => $exchangeCode,
        ]));
    }

    public function googleExchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $payload = Cache::pull("google_oauth_exchange:{$validated['code']}");
        if (! is_array($payload) || empty($payload['user_id'])) {
            throw ValidationException::withMessages([
                'code' => ['Sesi otorisasi Google tidak valid atau sudah kedaluwarsa. Silakan coba masuk lagi.'],
            ]);
        }

        $user = User::find($payload['user_id']);
        if (! $user) {
            throw ValidationException::withMessages([
                'code' => ['Akun Google tidak ditemukan. Silakan coba masuk lagi.'],
            ]);
        }

        return $this->issueGoogleAuthResponse(
            $request,
            $user,
            (bool) ($payload['remember'] ?? true),
            (bool) ($payload['is_new_user'] ?? false),
            $validated['device_name'] ?? 'desktop-web'
        );
    }

    public function googlePopup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            throw ValidationException::withMessages([
                'google' => ['Login dengan Google belum dikonfigurasi pada server.'],
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->redirectUrl('postmessage')
                ->user();
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'google' => ['Gagal memverifikasi akun dengan Google. Silakan coba beberapa saat lagi.'],
            ]);
        }

        $resolved = $this->resolveOrCreateGoogleUser($googleUser);
        if (isset($resolved['error'])) {
            $message = $resolved['error'] === 'email_unverified'
                ? 'Email pada akun Google Anda belum terverifikasi. Gunakan akun Google lain yang terverifikasi.'
                : 'Gagal memverifikasi akun dengan Google. Silakan coba beberapa saat lagi.';

            throw ValidationException::withMessages([
                'google' => [$message],
            ]);
        }

        return $this->issueGoogleAuthResponse(
            $request,
            $resolved['user'],
            (bool) ($validated['remember'] ?? true),
            $resolved['is_new_user'],
            $validated['device_name'] ?? 'desktop-web'
        );
    }

    /**
     * @return array{user?: User, is_new_user?: bool, error?: string}
     */
    private function resolveOrCreateGoogleUser(SocialiteUserContract $googleUser): array
    {
        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $name = Str::limit(trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Pengguna Google')), 255, '');
        $avatar = $googleUser->getAvatar();
        $avatarUrl = is_string($avatar) && trim($avatar) !== '' ? Str::limit(trim($avatar), 500, '') : null;

        $raw = property_exists($googleUser, 'user') && is_array($googleUser->user) ? $googleUser->user : [];
        $emailVerified = array_key_exists('email_verified', $raw)
            ? filter_var($raw['email_verified'], FILTER_VALIDATE_BOOLEAN)
            : true;

        if ($googleId === '' || $email === '') {
            return ['error' => 'oauth_failed'];
        }

        if (! $emailVerified) {
            return ['error' => 'email_unverified'];
        }

        $result = DB::transaction(function () use ($googleId, $email, $name, $avatarUrl) {
            $user = User::where('google_id', $googleId)->first();
            $isNewUser = false;

            if (! $user) {
                $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
                if ($user && $user->google_id && $user->google_id !== $googleId) {
                    return null;
                }
            }

            if ($user) {
                $updates = [];
                if (! $user->google_id) {
                    $updates['google_id'] = $googleId;
                }
                if (! $user->email_verified_at) {
                    $updates['email_verified_at'] = now();
                }
                if (! $user->avatar_url && $avatarUrl) {
                    $updates['avatar_url'] = $avatarUrl;
                }
                if ($updates !== []) {
                    $user->forceFill($updates)->save();
                }
            } else {
                $isNewUser = true;
                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'nim' => null,
                    'study_program' => null,
                    'password' => null,
                    'timezone' => 'Asia/Jakarta',
                    'avatar_url' => $avatarUrl,
                    'password_changed_at' => null,
                ]);
                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => now(),
                ])->save();
            }

            return [
                'user' => $user,
                'is_new_user' => $isNewUser,
            ];
        });

        if (! $result) {
            return ['error' => 'oauth_failed'];
        }

        return $result;
    }

    private function issueGoogleAuthResponse(
        Request $request,
        User $user,
        bool $remember,
        bool $isNewUser,
        string $deviceName
    ): JsonResponse {
        $expiresAt = $remember ? now()->addDays(30) : now()->addDays(7);
        $token = $user->createToken($deviceName, ['*'], $expiresAt)->plainTextToken;

        $this->recordAuthLog($request, 'login', $user->email, $user->id);

        return response()->json([
            'message' => 'Login dengan Google berhasil.',
            'data' => [
                'user' => $user->load('telegramConnection')->withAuthAttributes(),
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
                'remember' => $remember,
                'is_new_user' => $isNewUser,
            ],
        ]);
    }

    public function completeProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', Rule::unique('users', 'nim')->ignore($user->id)],
            'study_program' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'string', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profil mahasiswa berhasil dilengkapi.',
            'data' => $user->fresh()->load('telegramConnection')->withAuthAttributes(),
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
            'data' => $request->user()->load('telegramConnection')->withAuthAttributes(),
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

    /**
     * @param  array<string, string>  $query
     */
    private function frontendRedirectUrl(string $path, array $query = []): string
    {
        $baseUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
        $cleanPath = ltrim($path, '/');
        $url = "{$baseUrl}/{$cleanPath}";

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $url;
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
