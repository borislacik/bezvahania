<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Mobile\MobilePanel;
use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [...BookingActions::all(), EditAction::make()];

        return MobilePanel::isCurrent()
            ? [...MobilePanel::contactActions(), ActionGroup::make($actions)->label(__('mobile.actions.more'))->button()->color('gray')]
            : $actions;
    }
}
