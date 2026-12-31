<?php

namespace App\Support;

use App\Exceptions\CalendarSyncException;
use App\Models\Booking;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Blocks the time of a workshop in the operator's Google Calendar (service account, Calendar API v3).
 *
 * Google gets only the name and time of the workshop. Never add personal data of the customer or the booking
 * reference here: the privacy policy does not cover it (docs/features/google-calendar.md).
 */
class GoogleCalendar
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const API_URL = 'https://www.googleapis.com/calendar/v3/calendars/';

    private const SCOPE = 'https://www.googleapis.com/auth/calendar.events';

    private ?string $token = null;

    public function isEnabled(): bool
    {
        return filled(config('services.google_calendar.id')) && filled(config('services.google_calendar.credentials'));
    }

    /**
     * @throws CalendarSyncException when the calendar is not accessible
     */
    public function checkAccess(): void
    {
        $this->ensureSuccess($this->send(fn (PendingRequest $http): Response => $http->get($this->eventsUrl(), ['maxResults' => 1])));
    }

    /**
     * Creates the event, or restores it when it already exists. Safe to repeat.
     *
     * @throws CalendarSyncException
     */
    public function block(Booking $booking): void
    {
        $event = $this->event($booking);
        $response = $this->send(fn (PendingRequest $http): Response => $http->post($this->eventsUrl(), $event));

        if ($response->status() === 409) {
            $response = $this->send(fn (PendingRequest $http): Response => $http->put($this->eventsUrl($event['id']), $event));
        }

        $this->ensureSuccess($response);
    }

    /**
     * Removes the event. An event that is already gone is not an error.
     *
     * @throws CalendarSyncException
     */
    public function release(Booking $booking): void
    {
        $response = $this->send(fn (PendingRequest $http): Response => $http->delete($this->eventsUrl($this->eventId($booking))));

        if (! in_array($response->status(), [404, 410], true)) {
            $this->ensureSuccess($response);
        }
    }

    /**
     * @return array{id: string, status: string, summary: string, start: array<string, string>, end: array<string, string>, visibility: string, transparency: string}
     */
    private function event(Booking $booking): array
    {
        $timezone = (string) config('app.timezone');
        $date = $booking->date->toDateString();
        $time = fn (string $clock): array => [
            'dateTime' => Carbon::parse("{$date} {$clock}", $timezone)->toRfc3339String(),
            'timeZone' => $timezone,
        ];

        return [
            'id' => $this->eventId($booking),
            'status' => 'confirmed',
            'summary' => __('calendar.blocker', ['course' => $booking->course->name]),
            'start' => $time($booking->time_slot->startsAt()),
            'end' => $time($booking->time_slot->endsAt($booking->course->duration_minutes)),
            'visibility' => 'private',
            'transparency' => 'opaque',
        ];
    }

    /**
     * A stable ID that says nothing about the booking (Google allows 0-9 and a-v).
     */
    private function eventId(Booking $booking): string
    {
        return hash_hmac('sha256', 'google-calendar-'.$booking->id, (string) config('app.key'));
    }

    private function eventsUrl(?string $eventId = null): string
    {
        return self::API_URL.rawurlencode((string) config('services.google_calendar.id')).'/events'.($eventId !== null ? "/{$eventId}" : '');
    }

    /**
     * @param  Closure(PendingRequest): Response  $request
     */
    private function send(Closure $request): Response
    {
        $this->token ??= $this->requestToken();

        return $this->attempt(fn (): Response => $request($this->http()->withToken($this->token)));
    }

    /**
     * Exchanges a signed assertion of the service account for a short-lived access token.
     */
    private function requestToken(): string
    {
        $credentials = json_decode((string) base64_decode((string) config('services.google_calendar.credentials'), true), true);
        $key = is_array($credentials) ? openssl_pkey_get_private((string) ($credentials['private_key'] ?? '')) : false;

        if ($key === false || blank($credentials['client_email'] ?? null)) {
            throw new CalendarSyncException('Google Calendar: the service account key is not valid.');
        }

        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $payload = $encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => now()->timestamp,
            'exp' => now()->addHour()->timestamp,
        ]));
        openssl_sign($payload, $signature, $key, OPENSSL_ALGO_SHA256);

        $response = $this->attempt(fn (): Response => $this->http()->asForm()->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $payload.'.'.$encode((string) $signature),
        ]));
        $this->ensureSuccess($response);

        return (string) $response->json('access_token');
    }

    /**
     * Every request here can be repeated safely, because events have a fixed ID.
     */
    private function http(): PendingRequest
    {
        return Http::connectTimeout(4)->timeout(8)->retry(2, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException
            || ($exception instanceof RequestException && $exception->response->serverError()), throw: false);
    }

    /**
     * @param  Closure(): Response  $request
     */
    private function attempt(Closure $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            throw new CalendarSyncException('Google Calendar: no connection.');
        }
    }

    private function ensureSuccess(Response $response): void
    {
        if ($response->failed()) {
            $reason = $response->json('error.status') ?? $response->json('error.errors.0.reason') ?? $response->json('error');

            throw new CalendarSyncException('Google Calendar: HTTP '.$response->status().(is_string($reason) ? " ({$reason})" : ''));
        }
    }
}
