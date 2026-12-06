<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class PollTelegramUpdates extends Command
{
    protected $signature = 'academate:telegram-poll {--once : Poll once and exit (useful for testing)} {--timeout=20 : Long-polling timeout in seconds}';

    protected $description = 'Poll Telegram Bot API updates locally so /link commands work without a public webhook';

    public function handle(TelegramBotService $bot): int
    {
        if (empty(config('services.telegram.bot_token'))) {
            $this->error('TELEGRAM_BOT_TOKEN belum diisi di .env.');

            return self::FAILURE;
        }

        $me = $bot->getMe();
        if (! $me) {
            $this->error('Gagal terhubung ke Telegram Bot API. Periksa TELEGRAM_BOT_TOKEN Anda.');

            return self::FAILURE;
        }

        $botUsername = $me['username'] ?? config('services.telegram.bot_username');
        $this->info("Polling aktif untuk bot @{$botUsername}. Tekan Ctrl+C untuk berhenti.");

        $offset = 0;
        $once = (bool) $this->option('once');
        $timeout = $once ? 0 : (int) $this->option('timeout');

        do {
            $updates = $bot->getUpdates($offset, $timeout);

            foreach ($updates as $update) {
                $offset = ((int) ($update['update_id'] ?? 0)) + 1;
                $result = $bot->handleIncomingUpdate($update);

                if (! empty($result['user_id'])) {
                    $username = $result['username'] ?? 'unknown';
                    $this->info("Akun user #{$result['user_id']} berhasil terhubung ke {$username}.");
                }
            }
        } while (! $once);

        return self::SUCCESS;
    }
}
