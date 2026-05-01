<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public static function push(User|int $user, string $type, string $title, ?string $body = null, ?string $link = null, array $data = []): AppNotification
    {
        return AppNotification::create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'link'    => $link,
            'data'    => $data ?: null,
        ]);
    }

    public static function pushMany(iterable $users, string $type, string $title, ?string $body = null, ?string $link = null, array $data = []): void
    {
        foreach ($users as $user) {
            self::push($user, $type, $title, $body, $link, $data);
        }
    }
}
