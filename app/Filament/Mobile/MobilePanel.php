<?php

namespace App\Filament\Mobile;

use App\Filament\Mobile\Pages\Availability;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;

/**
 * Differences of the phone version from the full administration. Both use the same resources and actions.
 */
final class MobilePanel
{
    public const ID = 'mobile';

    public static function isCurrent(): bool
    {
        return Filament::getCurrentPanel()?->getId() === self::ID;
    }

    /**
     * @return list<array{label: string, icon: string, url: string, active: bool, badge: string|null}>
     */
    public static function navigation(): array
    {
        $item = fn (string $key, string $icon, string $url, string $routes, ?string $badge = null): array => [
            'label' => __("mobile.navigation.{$key}"),
            'icon' => $icon,
            'url' => $url,
            'active' => request()->routeIs('filament.'.self::ID.'.'.$routes),
            'badge' => $badge,
        ];

        return [
            $item('dashboard', 'heroicon-o-home', Dashboard::getUrl(panel: self::ID), 'pages.dashboard'),
            $item('bookings', 'heroicon-o-calendar-days', BookingResource::getUrl(panel: self::ID), 'resources.bookings.*'),
            $item('availability', 'heroicon-o-no-symbol', Availability::getUrl(panel: self::ID), 'pages.availability'),
            $item('messages', 'heroicon-o-envelope', ContactMessageResource::getUrl(panel: self::ID), 'resources.contact-messages.*', ContactMessageResource::getNavigationBadge()),
        ];
    }

    /**
     * A booking as a card instead of a wide table row.
     *
     * @return array{Stack}
     */
    public static function bookingColumns(bool $inList = true): array
    {
        return [
            Stack::make([
                TextColumn::make('date')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(fn (Booking $record): string => $record->date->translatedFormat('D j. n. Y').' · '.$record->timeRange()),
                TextColumn::make('course.name')->wrap(),
                TextColumn::make('contact_name')
                    ->formatStateUsing(fn (Booking $record): string => $record->contact_name.' · '.trans_choice('mobile.people', $record->participants))
                    ->color('gray')
                    ->searchable($inList),
                TextColumn::make('address')->icon('heroicon-m-map-pin')->color('gray')->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->visible($inList)
                    ->extraAttributes(['class' => 'pt-1']),
            ])->space(1),
        ];
    }

    /**
     * @return list<Action>
     */
    public static function contactActions(): array
    {
        return [
            Action::make('call')
                ->label(__('mobile.actions.call'))
                ->icon('heroicon-m-phone')
                ->url(fn (Booking $record): string => 'tel:'.preg_replace('/\s+/', '', $record->phone)),
            Action::make('navigate')
                ->label(__('mobile.actions.navigate'))
                ->icon('heroicon-m-map-pin')
                ->color('gray')
                ->url(fn (Booking $record): string => 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($record->address), shouldOpenInNewTab: true),
        ];
    }
}
