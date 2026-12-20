<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\User;

class Notify
{
    public static function send(?int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if (! $userId) {
            return;
        }

        AppNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
        ]);
    }

    public static function admins(string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        User::where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->pluck('id')
            ->each(fn (int $id) => self::send($id, $title, $message, $type, $link));
    }
}
