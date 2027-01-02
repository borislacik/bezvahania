<?php

namespace App\Support;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;

/**
 * Sends notifications to the phones with the admin app (Web Push, docs/features/mobile-app.md).
 *
 * The text shows on a locked screen: never put personal data of a customer into it.
 */
class PushNotifications
{
    /** Undelivered notifications (phone is off) expire after a day. */
    private const TTL = 86400;

    public function __construct(private readonly ClientInterface $http) {}

    public function isEnabled(): bool
    {
        return filled(config('services.web_push.public_key')) && filled(config('services.web_push.private_key'));
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @return int number of phones the push service accepted the notification for
     */
    public function send(Collection $subscriptions, string $title, string $body, string $url): int
    {
        if (! $this->isEnabled() || $subscriptions->isEmpty()) {
            return 0;
        }

        $webPush = new WebPush(
            ['VAPID' => [
                'subject' => (string) config('app.url'),
                'publicKey' => (string) config('services.web_push.public_key'),
                'privateKey' => (string) config('services.web_push.private_key'),
            ]],
            ['TTL' => self::TTL, 'urgency' => 'high'],
            $this->http,
        );
        $payload = (string) json_encode(['title' => $title, 'body' => $body, 'url' => $url], JSON_UNESCAPED_UNICODE);
        $accepted = 0;

        foreach ($subscriptions as $subscription) {
            $report = $webPush->sendOneNotification(
                new Subscription($subscription->endpoint, $subscription->public_key, $subscription->auth_token, ContentEncoding::aes128gcm),
                $payload,
            );

            if ($report->isSuccess()) {
                $accepted++;
            } elseif ($report->isSubscriptionExpired()) {
                $subscription->delete();
            } else {
                // The reason may contain the secret endpoint, so only the status is logged.
                Log::warning('Push notification was not accepted.', ['status' => $report->getResponse()?->getStatusCode()]);
            }
        }

        return $accepted;
    }
}
