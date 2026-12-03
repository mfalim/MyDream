<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'event_id',
        'vendor_id',
        'price',
        'member_id',
        'activity',
        'location',
        'start_time',
        'end_time',
        'notes',
        'status',
        'agreed_fee',
        'paid_amount',
        'payment_status',
        'paid_at',
        'payment_notes',
        'payout_proof_path',
    ];

    protected $casts = [
        'start_time' => 'datetime:Y-m-d H:i:s',
        'end_time' => 'datetime:Y-m-d H:i:s',
        'agreed_fee' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected $appends = [
        'schedule_date',
        'day_number',
        'is_overnight',
        'time_range_label',
    ];

    public function getScheduleDateAttribute(): ?string
    {
        return $this->start_time?->toDateString();
    }

    public function getDayNumberAttribute(): int
    {
        // Nilai yang dihitung dari Event (lihat Event::syncScheduleDayNumbers) diutamakan.
        if (isset($this->attributes['day_number'])) {
            return (int) $this->attributes['day_number'];
        }

        $eventDate = $this->relationLoaded('event') ? $this->event?->event_date : null;

        if (! $eventDate || ! $this->start_time) {
            return 1;
        }

        return max(1, $eventDate->copy()->startOfDay()->diffInDays($this->start_time->copy()->startOfDay(), false) + 1);
    }

    public function getIsOvernightAttribute(): bool
    {
        return $this->start_time && $this->end_time && ! $this->start_time->isSameDay($this->end_time);
    }

    public function getTimeRangeLabelAttribute(): string
    {
        if (! $this->start_time) {
            return '-';
        }

        if ($this->end_time && $this->is_overnight) {
            $startLabel = $this->start_time->locale('id')->translatedFormat('d M H:i');
            $endLabel = $this->end_time->locale('id')->translatedFormat('d M H:i');

            return "{$startLabel} - {$endLabel} WIB";
        }

        $label = $this->start_time->format('H:i');
        if ($this->end_time) {
            return $label . ' - ' . $this->end_time->format('H:i') . ' WIB';
        }

        return $label . ' WIB';
    }

    protected static function booted(): void
    {
        static::creating(function (self $schedule) {
            if (! $schedule->vendor_id) {
                return;
            }

            // Slot tambahan vendor yang sama di event yang sama tidak menggandakan nilai kontrak.
            if ($schedule->event_id && $schedule->price === null && $schedule->agreed_fee === null) {
                $hasPaidSlot = static::where('event_id', $schedule->event_id)
                    ->where('vendor_id', $schedule->vendor_id)
                    ->where('price', '>', 0)
                    ->exists();

                if ($hasPaidSlot) {
                    $schedule->price = 0;
                    $schedule->agreed_fee = 0;

                    return;
                }
            }

            if ($schedule->price === null) {
                $schedule->price = $schedule->vendor?->price;
            }

            if ($schedule->agreed_fee === null && $schedule->price !== null) {
                $schedule->agreed_fee = self::defaultPartnerFee((float) $schedule->price);
            }
        });
    }

    /**
     * Hitung Harga Nett Mitra (agreed_fee default) dari Harga Katalog berdasarkan persentase komisi WO.
     */
    public static function defaultPartnerFee(float $catalogPrice): float
    {
        if ($catalogPrice <= 0) {
            return 0.0;
        }

        $commissionPct = max(0, min(100, (int) config('mydream.vendor_commission_percent', 15)));

        return round($catalogPrice * (100 - $commissionPct) / 100, 2);
    }

    public function getPayoutProofUrlAttribute(): ?string
    {
        return $this->payout_proof_path ? asset('storage/' . ltrim($this->payout_proof_path, '/')) : null;
    }

    public function getEffectiveFeeAttribute(): float
    {
        if ($this->agreed_fee !== null && (float) $this->agreed_fee > 0) {
            return (float) $this->agreed_fee;
        }

        $catalogPrice = ($this->price !== null && (float) $this->price > 0)
            ? (float) $this->price
            : (float) ($this->vendor?->price ?? 0);

        return self::defaultPartnerFee($catalogPrice);
    }

    public function getRemainingFeeAttribute(): float
    {
        return max(0, $this->effective_fee - (float) ($this->paid_amount ?? 0));
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
