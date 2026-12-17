<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * The people who run the platform itself (not a client's admins): anyone
 * whose email is listed in PLATFORM_ADMINS or WAITLIST_ADMINS in .env.
 * They see site activity and pilot requests, and get alerts about them.
 */
class PlatformAdmins
{
    public static function emails(): array
    {
        return config('services.platform.admins', []);
    }

    public static function users(): Collection
    {
        $emails = self::emails();
        return $emails ? User::whereIn('email', $emails)->where('is_active', true)->get() : collect();
    }

    public static function is(?User $user): bool
    {
        return $user !== null && in_array(strtolower($user->email), self::emails(), true);
    }

    /**
     * Send after the response has gone to the browser, so a slow mail server
     * never delays the visitor's page.
     */
    public static function notify($notification, ?User $except = null): void
    {
        $exceptId = $except?->id;
        $send = function () use ($notification, $exceptId) {
            $users = self::users();
            $to = $users->reject(fn ($u) => $exceptId && $u->id === $exceptId);
            if ($to->isNotEmpty()) {
                Notifier::send($to->all(), $notification);
            }

            // Listed addresses with no active account still get the email.
            $withoutAccount = array_diff(self::emails(), $users->map(fn ($u) => strtolower($u->email))->all());
            if ($withoutAccount) {
                try {
                    Notification::route('mail', array_values($withoutAccount))->notify($notification);
                } catch (\Throwable $e) {
                    Log::warning('Platform alert email failed: ' . $e->getMessage());
                }
            }
        };

        app()->runningInConsole() ? $send() : app()->terminating($send);
    }
}
