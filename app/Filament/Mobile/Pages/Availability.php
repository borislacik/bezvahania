<?php

namespace App\Filament\Mobile\Pages;

use App\Enums\TimeSlot;
use App\Filament\Pages\Availability as FullAvailability;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The availability calendar for a narrow screen: tap a day, then block its parts with large buttons.
 */
class Availability extends FullAvailability
{
    protected string $view = 'filament.mobile.availability';

    public ?string $selected = null;

    public function getTitle(): string|Htmlable
    {
        return __('mobile.navigation.availability');
    }

    public function select(string $date): void
    {
        $this->selected = $date;
    }

    /**
     * The selected day belongs to the month shown before.
     */
    public function updatedMonth(): void
    {
        $this->selected = null;
    }

    public function previousMonth(): void
    {
        parent::previousMonth();
        $this->updatedMonth();
    }

    public function nextMonth(): void
    {
        parent::nextMonth();
        $this->updatedMonth();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $data = parent::getViewData();
        /** @var list<array{date: string, in_month: bool, past: bool}> $monthDays */
        $monthDays = $data['days'];
        $days = collect($monthDays)->where('in_month', true)->where('past', false);

        return [
            ...$data,
            'selectedDay' => $days->firstWhere('date', $this->selected) ?? $days->first(),
            'slotLabels' => collect(TimeSlot::cases())->mapWithKeys(fn (TimeSlot $slot): array => [$slot->value => $slot->label()])->all(),
        ];
    }
}
