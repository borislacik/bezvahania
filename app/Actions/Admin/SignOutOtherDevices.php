<?php

namespace App\Actions\Admin;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Signs the admin out everywhere except the current browser, e.g. after losing the phone, and turns off notifications.
 */
final class SignOutOtherDevices
{
    public function handle(User $user, string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $currentSessionId): void {
            $user->setRememberToken(Str::random(60));
            $user->save();

            DB::table((string) config('session.table'))->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();
            PushSubscription::query()->where('user_id', $user->id)->delete();
        });
    }
}
