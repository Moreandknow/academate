<?php

namespace App\Services;

use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    public function sendMessage(string $chatId, string $text): bool
    {
        $token = config('services.telegram.bot_token');

        if (empty($token)) {
            Log::info('Telegram bot token not configured; skipping outbound message.', [
                'chat_id' => $chatId,
            ]);

            return false;
        }

        try {
            $response = Http::timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Failed to send Telegram message.', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMe(): ?array
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->get("https://api.telegram.org/bot{$token}/getMe");

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to verify Telegram bot token.', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getUpdates(int $offset = 0, int $timeout = 20): array
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            return [];
        }

        try {
            $response = Http::timeout($timeout + 5)
                ->get("https://api.telegram.org/bot{$token}/getUpdates", [
                    'offset' => $offset,
                    'timeout' => $timeout,
                    'allowed_updates' => ['message'],
                ]);

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result', []);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to poll Telegram updates.', ['error' => $e->getMessage()]);
        }

        return [];
    }

    /**
     * Handle a single Telegram update payload (used by both webhook and local polling).
     *
     * @param  array<string, mixed>  $update
     * @return array{ok: bool, reason?: string, user_id?: int, username?: string|null}
     */
    public function handleIncomingUpdate(array $update): array
    {
        $message = $update['message'] ?? null;
        if (! is_array($message) || empty($message['chat']['id'])) {
            return ['ok' => true];
        }

        $chatId = (string) $message['chat']['id'];
        $username = isset($message['from']['username']) ? '@'.$message['from']['username'] : null;
        $text = trim((string) ($message['text'] ?? ''));

        if (! preg_match('/^\/(?:link|start)\s+(ACA-\d{6}|[A-Za-z0-9\-]{6,64})/i', $text, $matches)) {
            $this->sendMessage($chatId, 'Kirim perintah <code>/link ACA-XXXXXX</code> dari menu Pengaturan Academate untuk menghubungkan akun Anda.');

            return ['ok' => true];
        }

        $tokenCode = strtoupper($matches[1]);
        $linkToken = TelegramLinkToken::where('token', $tokenCode)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $linkToken) {
            $this->sendMessage($chatId, 'Kode tautan tidak valid atau sudah kedaluwarsa. Silakan buat kode baru di Pengaturan Academate.');

            return ['ok' => false, 'reason' => 'invalid_token'];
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

        $this->sendMessage($chatId, 'Akun Academate Anda berhasil terhubung! Pengingat jadwal dan tenggat akan dikirim otomatis ke chat ini.');

        return [
            'ok' => true,
            'user_id' => $linkToken->user_id,
            'username' => $username,
        ];
    }
}
