<?php

namespace App\Jobs;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\PushSubscription;
use App\Support\PushNotifications;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Tells the phones that a message from the website arrived. It gets no message on purpose: neither the sender nor the
 * text may appear on a locked screen. Runs after the response; the admin gets an e-mail too.
 */
class NotifyPhonesAboutMessage implements ShouldQueue
{
    use Queueable;

    public function handle(PushNotifications $pushNotifications): void
    {
        try {
            $pushNotifications->send(
                PushSubscription::query()->get(),
                __('mobile.push.new_message'),
                __('mobile.push.new_message_body'),
                ContactMessageResource::getUrl(panel: 'mobile'),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
