<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\TimeSlot;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property int $course_id
 * @property Carbon $date
 * @property TimeSlot $time_slot
 * @property BookingStatus $status
 * @property string|null $active_slot
 * @property string $contact_name
 * @property string $email
 * @property string $phone
 * @property string $address
 * @property string|null $billing_address
 * @property int $participants
 * @property string|null $note
 * @property string $price
 * @property int|null $bundle_booking_id
 * @property Carbon|null $consent_at
 * @property string|null $consent_version
 * @property Carbon|null $reminded_at
 * @property Carbon|null $calendar_synced_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property Carbon|null $anonymized_at
 * @property Carbon $created_at
 * @property-read Course $course
 * @property-read Booking|null $bundlePartner
 * @property-read Collection<int, Booking> $bundledBookings
 */
class Booking extends Model
{
    /** A workshop is for a group of 2 to 4 people (docs/decisions.md); a single person may book as well (30. 11. 2026). */
    public const MIN_PARTICIPANTS = 1;

    public const MAX_PARTICIPANTS = 4;

    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = [
        'reference', 'course_id', 'date', 'time_slot', 'status', 'contact_name', 'email', 'phone', 'address',
        'billing_address', 'participants', 'note', 'price', 'bundle_booking_id', 'consent_at', 'consent_version', 'reminded_at', 'calendar_synced_at', 'cancelled_at', 'cancellation_reason',
        'anonymized_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'time_slot' => TimeSlot::class,
            'status' => BookingStatus::class,
            'participants' => 'integer',
            'price' => 'decimal:2',
            'consent_at' => 'datetime',
            'reminded_at' => 'datetime',
            'calendar_synced_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->reference ??= self::newReference();
        });

        // Keep the unique slot key in sync with the status (see the bookings migration).
        static::saving(function (Booking $booking): void {
            $booking->active_slot = $booking->status->occupiesSlot()
                ? self::slotKey($booking->date, $booking->time_slot)
                : null;
        });
    }

    public static function slotKey(Carbon|string $date, TimeSlot $slot): string
    {
        return Carbon::parse($date)->toDateString().':'.$slot->value;
    }

    public static function newReference(): string
    {
        do {
            $reference = 'BV-'.Str::upper(Str::random(6));
        } while (self::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The earlier booking of the other bundled course that this booking's bundle price is based on.
     *
     * @return BelongsTo<Booking, $this>
     */
    public function bundlePartner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'bundle_booking_id');
    }

    /**
     * Later bookings that got the bundle price thanks to this booking.
     *
     * @return HasMany<Booking, $this>
     */
    public function bundledBookings(): HasMany
    {
        return $this->hasMany(self::class, 'bundle_booking_id');
    }

    /**
     * The other booking of the bundle, in either direction (only bookings that still count).
     */
    public function bundleCounterpart(): ?self
    {
        $partner = $this->bundlePartner;

        if ($partner !== null && $partner->status->countsForBundle()) {
            return $partner;
        }

        return $this->bundledBookings->first(fn (Booking $booking): bool => $booking->status->countsForBundle());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed)
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            // "morning" comes after "afternoon" in the alphabet.
            ->orderByDesc('time_slot');
    }

    public function startsAt(): Carbon
    {
        return $this->date->copy()->setTimeFromTimeString($this->time_slot->startsAt());
    }

    /**
     * Time of the workshop by its length, e.g. "9:00 – 11:00".
     */
    public function timeRange(): string
    {
        return $this->time_slot->range($this->course->duration_minutes);
    }

    /**
     * Part of the day with the time of the workshop, e.g. "Doobeda (9:00 – 11:00)".
     */
    public function timeLabel(): string
    {
        return $this->time_slot->label($this->course->duration_minutes);
    }

    /**
     * Whether an upcoming booking is missing in Google Calendar, or a cancelled one is still there.
     */
    public function needsCalendarSync(): bool
    {
        return ! $this->date->isBefore(today())
            && $this->status->occupiesSlot() === ($this->calendar_synced_at === null);
    }

    public function isRemindable(): bool
    {
        return $this->status === BookingStatus::Confirmed && $this->startsAt()->isFuture();
    }

    public function isCancellable(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }
}
