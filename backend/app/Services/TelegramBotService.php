<?php

namespace App\Services;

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
}
