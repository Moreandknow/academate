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
            'remind_schedule_mins' => ['sometimes', 'integer', 'min:0', 'max:180'],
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

        $message = $request->input('message');
        if (! is_array($message) || empty($message['chat']['id'])) {
            return response()->json(['ok' => true]);
        }

        $chatId = (string) $message['chat']['id'];
        $username = isset($message['from']['username']) ? '@'.$message['from']['username'] : null;
        $text = trim((string) ($message['text'] ?? ''));

        if (! preg_match('/^\/(?:link|start)\s+(ACA-\d{6}|[A-Za-z0-9\-]{6,64})/i', $text, $matches)) {
            $this->bot->sendMessage($chatId, 'Kirim perintah <code>/link ACA-XXXXXX</code> dari menu Pengaturan Academate untuk menghubungkan akun Anda.');

            return response()->json(['ok' => true]);
        }

        $tokenCode = strtoupper($matches[1]);
        $linkToken = TelegramLinkToken::where('token', $tokenCode)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $linkToken) {
            $this->bot->sendMessage($chatId, 'Kode tautan tidak valid atau sudah kedaluwarsa. Silakan buat kode baru di Pengaturan Academate.');

            return response()->json(['ok' => false, 'reason' => 'invalid_token']);
        }

        DB::transaction(function () use ($linkToken, $chatId, $username) {
            TelegramConnection::where('telegram_chat_id', $chatId)
                ->where('user_id', '!=', $linkToken->user_id)
                ->delete();

            TelegramConnection::updateOrCreate(
                ['user_id' => $linkToken->user_id],
                [
                    'telegram_chat_id' => $chatId,
                    'telegram_username' => $username,
                    'is_active' => true,
                    'connected_at' => now(),
                ]
            );

            $linkToken->update(['used_at' => now()]);
        });

        $this->bot->sendMessage($chatId, 'Akun Academate Anda berhasil terhubung! Pengingat jadwal dan tenggat akan dikirim otomatis ke chat ini.');

        return response()->json(['ok' => true]);
    }
}
