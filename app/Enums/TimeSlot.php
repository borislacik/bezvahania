<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Filament\Support\Contracts\HasLabel;

/**
 * The two bookable parts of a day (docs/decisions.md, question 4).
 */
enum TimeSlot: string implements HasLabel
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';

    /** Length of the whole slot. */
    public const MINUTES = 240;

    /**
     * E.g. "Doobeda (9:00 – 13:00)", or with the end time of a workshop that is shorter than the slot.
     */
    public function label(?int $minutes = null): string
    {
        return __("enums.time_slot.{$this->value}", ['range' => $this->range($minutes)]);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function startsAt(): string
    {
        return match ($this) {
            self::Morning => '09:00',
            self::Afternoon => '15:00',
        };
    }

    /**
     * End of the slot, or of a workshop that takes the given number of minutes (never later than the slot).
     */
    public function endsAt(?int $minutes = null): string
    {
        $minutes = min($minutes ?? self::MINUTES, self::MINUTES);

        return CarbonImmutable::createFromFormat('!H:i', $this->startsAt())->addMinutes($minutes)->format('H:i');
    }

    /**
     * Human readable range, e.g. "9:00 – 13:00".
     */
    public function range(?int $minutes = null): string
    {
        return ltrim($this->startsAt(), '0').' – '.ltrim($this->endsAt($minutes), '0');
    }
}
