<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;

class DateTimeInput
{
    public static function toUtc(string $value, ?User $user = null): Carbon
    {
        $fallbackTimezone = $user?->timezone ?: 'Asia/Jakarta';

        return Carbon::parse($value, $fallbackTimezone)->utc();
    }
}
