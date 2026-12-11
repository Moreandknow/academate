<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelegramController extends Controller
{
    public function __construct(
        private readonly TelegramBotService $bot,
    ) {}

    public function status(Request $request): JsonResponse
    {
        $user = $request->user()->load('telegramConnection');
        $connection = $user->telegramConnection;

        $activeToken = TelegramLinkToken::where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        return response()->json([
            'data' => [
                'is_connected' => $connection !== null,
                'connection' => $connection,
                'bot_username' => config('services.telegram.bot_username', 'AcademateBot'),
                'pending_token' => $activeToken ? [
                    'token' => $activeToken->token,
                    'command' => "/link {$activeToken->token}",
                    'expires_at' => $activeToken->expires_at->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    public function createLinkToken(Request $request): JsonResponse
    {
        $user = $request->user();

        $token = DB::transaction(function () use ($user) {
            TelegramLinkToken::where('user_id', $user->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['expires_at' => now()]);

            do {
                $code = 'ACA-'.random_int(100000, 999999);
            } while (TelegramLinkToken::where('token', $code)->exists());

            return TelegramLinkToken::create([
                'user_id' => $user->id,
                'token' => $code,
                'expires_at' => now()->addMinutes(15),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Kode tautan Telegram berhasil dibuat.',
            'data' => [
                'token' => $token->token,
                'command' => "/link {$token->token}",
                'bot_username' => config('services.telegram.bot_username', 'AcademateBot'),
                'expires_at' => $token->expires_at->toIso8601String(),
            ],
        ], 201);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'remind_task_h24' => ['sometimes', 'boolean'],
            'remind_task_h3' => ['sometimes', 'boolean'],
            'remind_schedule_mins' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'stop_on_task_done' => ['sometimes', 'boolean'],
        ]);

        $connection = $request->user()->telegramConnection;

        if (! $connection) {
            return response()->json([
                'message' => 'Akun Telegram belum terhubung.',
            ], 404);
        }

        $connection->update($validated);

        return response()->json([
            'message' => 'Preferensi pengingat Telegram berhasil diperbarui.',
            'data' => $connection->fresh(),
        ]);
    }

    public function sendTest(Request $request): JsonResponse
    {
        $user = $request->user()->load('telegramConnection');
        $connection = $user->telegramConnection;

        if (! $connection) {
            return response()->json([
                'message' => 'Akun Telegram belum terhubung.',
            ], 404);
        }

        $sent = $this->bot->sendMessage(
            $connection->telegram_chat_id,
            "<b>Academate</b>\nHalo {$user->name}, ini adalah notifikasi uji coba pengingat jadwal &amp; tenggat tugas Anda."
        );

        return response()->json([
            'message' => $sent
                ? 'Notifikasi uji coba berhasil dikirim ke Telegram Anda.'
                : 'Koneksi tersimpan, namun pengiriman ke Telegram Bot API belum aktif atau gagal.',
            'data' => ['sent' => $sent],
        ]);
    }

    public function disconnect(Request $request): JsonResponse
    {
        $user = $request->user();
        TelegramConnection::where('user_id', $user->id)->delete();
        TelegramLinkToken::where('user_id', $user->id)->whereNull('used_at')->delete();

        return response()->json([
            'message' => 'Koneksi akun Telegram berhasil diputuskan.',
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = config('services.telegram.webhook_secret');
        if (! empty($secret) && $request->header('X-Telegram-Bot-Api-Secret-Token') !== $secret) {
            return response()->json(['message' => 'Unauthorized webhook secret.'], 403);
        }

        $result = $this->bot->handleIncomingUpdate($request->all());

        return response()->json($result);
    }
}
