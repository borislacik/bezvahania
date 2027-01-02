<?php

namespace App\Filament\Mobile\Widgets;

use App\Models\PushSubscription;
use App\Support\PushNotifications;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

/**
 * Installing the app and turning notifications on or off. The browser part is in resources/js/mobile-app.js.
 */
class PhoneSetup extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.mobile.phone-setup';

    /**
     * Saves the subscription created by the browser. Repeated on every visit, so the server always knows the phone.
     *
     * @param  array<string, mixed>  $subscription
     */
    public function subscribe(array $subscription): void
    {
        /** @var array{endpoint: string, keys: array{p256dh: string, auth: string}} $data */
        $data = Validator::validate($subscription, [
            'endpoint' => ['required', 'string', 'url:https', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);

        PushSubscription::query()->updateOrCreate(['endpoint_hash' => PushSubscription::hashOf($data['endpoint'])], [
            'user_id' => Filament::auth()->id(),
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
        ]);
    }

    public function unsubscribe(string $endpoint): void
    {
        $this->subscriptions($endpoint)->delete();
    }

    public function sendTest(string $endpoint, PushNotifications $pushNotifications): void
    {
        $accepted = $pushNotifications->send(
            $this->subscriptions($endpoint)->get(),
            __('mobile.push.test'),
            __('mobile.push.test_body'),
            (string) Filament::getUrl(),
        );

        if ($accepted === 0) {
            Notification::make()->danger()->title(__('mobile.setup.test_failed'))->send();
        }
    }

    /**
     * @return Builder<PushSubscription>
     */
    private function subscriptions(string $endpoint): Builder
    {
        return PushSubscription::query()->where('user_id', Filament::auth()->id())->where('endpoint_hash', PushSubscription::hashOf($endpoint));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['publicKey' => app(PushNotifications::class)->isEnabled() ? config('services.web_push.public_key') : ''];
    }
}
