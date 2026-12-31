<?php

namespace App\Filament\Resources\Bookings;

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\SendBookingReminder;
use App\Actions\Bookings\SyncBookingToCalendar;
use App\Enums\BookingStatus;
use App\Exceptions\CalendarSyncException;
use App\Models\Booking;
use App\Support\GoogleCalendar;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Status actions shared by the bookings table and the booking detail page.
 */
final class BookingActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::syncCalendar(), self::remind(), self::complete(), self::noShow(), self::cancel()];
    }

    /**
     * Offered only when the automatic update of Google Calendar failed.
     */
    public static function syncCalendar(): Action
    {
        return Action::make('sync_calendar')
            ->label(fn (Booking $record): string => $record->status->occupiesSlot() ? __('admin.actions.calendar_add') : __('admin.actions.calendar_remove'))
            ->icon('heroicon-o-calendar')
            ->color('warning')
            ->visible(fn (Booking $record): bool => self::isMissingInCalendar($record))
            ->action(function (Booking $record): void {
                try {
                    app(SyncBookingToCalendar::class)->handle($record);
                } catch (CalendarSyncException $exception) {
                    report($exception);
                    Notification::make()->danger()->title(__('admin.actions.calendar_failed'))->body(__('admin.actions.calendar_failed_help'))->send();

                    return;
                }

                Notification::make()->success()->title(__('admin.actions.calendar_updated'))->send();
            });
    }

    public static function isMissingInCalendar(Booking $booking): bool
    {
        return app(GoogleCalendar::class)->isEnabled() && $booking->needsCalendarSync();
    }

    public static function remind(): Action
    {
        return Action::make('remind')
            ->label(__('admin.actions.remind'))
            ->icon('heroicon-o-bell-alert')
            ->color('gray')
            ->visible(fn (Booking $record): bool => $record->isRemindable())
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => __('admin.actions.remind_heading', ['reference' => $record->reference]))
            ->modalDescription(fn (Booking $record): string => $record->reminded_at !== null
                ? __('admin.actions.remind_again', ['date' => $record->reminded_at->format('j. n. Y H:i')])
                : __('admin.actions.remind_description', ['email' => $record->email]))
            ->action(function (Booking $record): void {
                try {
                    app(SendBookingReminder::class)->handle($record);
                } catch (TransportExceptionInterface $exception) {
                    report($exception);
                    Notification::make()->danger()->title(__('admin.actions.remind_failed'))->body(__('admin.actions.remind_failed_help'))->send();

                    return;
                }

                Notification::make()->success()->title(__('admin.actions.reminded'))->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(__('admin.actions.cancel'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Booking $record): bool => $record->isCancellable())
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => __('admin.actions.cancel_heading', ['reference' => $record->reference]))
            ->modalDescription(__('admin.actions.cancel_description'))
            ->schema([
                Textarea::make('reason')->label(__('admin.fields.cancellation_reason'))->rows(3)->maxLength(1000),
            ])
            ->action(function (Booking $record, array $data): void {
                $cancelBooking = app(CancelBooking::class);
                $repriced = $cancelBooking->dependentBookings($record)->pluck('reference');

                $cancelBooking->handle($record, $data['reason'] ?? null);

                Notification::make()->success()->title(__('admin.actions.cancelled'))
                    ->body($repriced->isNotEmpty() ? __('admin.actions.cancelled_repriced', ['references' => $repriced->implode(', ')]) : null)
                    ->send();
            });
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label(__('admin.actions.complete'))
            ->icon('heroicon-o-check-badge')
            ->color('info')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Confirmed && ! $record->date->isFuture())
            ->action(function (Booking $record): void {
                $record->update(['status' => BookingStatus::Completed]);
                Notification::make()->success()->title(__('admin.actions.completed'))->send();
            });
    }

    public static function noShow(): Action
    {
        return Action::make('no_show')
            ->label(__('admin.actions.no_show'))
            ->icon('heroicon-o-no-symbol')
            ->color('warning')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Confirmed && ! $record->date->isFuture())
            ->requiresConfirmation()
            ->action(function (Booking $record): void {
                $record->update(['status' => BookingStatus::NoShow]);
                Notification::make()->success()->title(__('admin.actions.no_show_done'))->send();
            });
    }
}
