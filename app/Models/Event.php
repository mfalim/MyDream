<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Event extends Model
{
    protected $fillable = [
        'booking_id',
        'name',
        'photo',
        'event_type',
        'event_date',
        'end_date',
        'guest_count',
        'start_time',
        'end_time',
        'package_id',
        'notes',
        'status'
    ];

    protected $casts = [
        'event_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
    ];

    protected $appends = [
        'duration_days',
        'is_multi_day',
        'date_label',
    ];

    protected static function booted(): void
    {
        // end_date tidak boleh kosong / lebih awal dari event_date.
        static::saving(function (self $event) {
            if ($event->event_date && (! $event->end_date || $event->end_date->lt($event->event_date))) {
                $event->end_date = $event->event_date->copy();
            }
        });
    }

    public function getDurationDaysAttribute(): int
    {
        if (! $this->event_date || ! $this->end_date) {
            return 1;
        }

        return max(1, $this->event_date->diffInDays($this->end_date) + 1);
    }

    public function getIsMultiDayAttribute(): bool
    {
        return $this->duration_days > 1;
    }

    /** "14 Desember 2026" atau "14 - 15 Desember 2026". */
    public function getDateLabelAttribute(): string
    {
        if (! $this->event_date) {
            return '-';
        }

        $start = $this->event_date->copy()->locale('id');
        $end = ($this->end_date ?? $this->event_date)->copy()->locale('id');

        if ($start->isSameDay($end)) {
            return $start->translatedFormat('d F Y');
        }

        return $start->isSameMonth($end)
            ? $start->translatedFormat('d') . ' - ' . $end->translatedFormat('d F Y')
            : $start->translatedFormat('d F') . ' - ' . $end->translatedFormat('d F Y');
    }

    /** Daftar tanggal pelaksanaan untuk dropdown "Hari ke-N". */
    public function getDateOptionsAttribute(): array
    {
        $options = [];
        if (! $this->event_date) {
            return $options;
        }

        for ($i = 0; $i < $this->duration_days; $i++) {
            $date = $this->event_date->copy()->addDays($i)->locale('id');
            $options[] = [
                'day' => $i + 1,
                'date' => $date->toDateString(),
                'label' => 'Hari ke-' . ($i + 1) . ' (' . $date->translatedFormat('d M Y') . ')',
            ];
        }

        return $options;
    }

    /** Jadwal terurut kronologis dan dikelompokkan per tanggal mulai. */
    public function schedulesByDay()
    {
        $schedules = $this->relationLoaded('schedules') ? $this->schedules : $this->schedules()->get();

        return $schedules
            ->sortBy('start_time')
            ->groupBy(fn ($schedule) => $schedule->start_time->toDateString());
    }

    /**
     * Isi atribut `day_number` (Hari ke-N) pada jadwal yang sudah dimuat, tanpa memuat relasi event
     * (menghindari rekursi event -> schedules -> event pada serialisasi JSON).
     */
    public function syncScheduleDayNumbers(): static
    {
        if (! $this->relationLoaded('schedules') || ! $this->event_date) {
            return $this;
        }

        $base = $this->event_date->copy()->startOfDay();

        foreach ($this->schedules as $schedule) {
            if ($schedule->start_time) {
                $schedule->setAttribute(
                    'day_number',
                    max(1, $base->diffInDays($schedule->start_time->copy()->startOfDay(), false) + 1)
                );
            }
        }

        return $this;
    }

    public function scopeOverlappingDate($query, $date)
    {
        $date = Carbon::parse($date)->toDateString();

        return $query->whereDate('event_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }

    public function scopeOverlappingRange($query, $from, $to)
    {
        return $query
            ->whereDate('event_date', '<=', Carbon::parse($to)->toDateString())
            ->whereDate('end_date', '>=', Carbon::parse($from)->toDateString());
    }

    public function getEndDateTimeAttribute(): Carbon
    {
        $endDate = $this->end_date ?? $this->event_date;

        return Carbon::parse($endDate)
            ->setTimeFromTimeString($this->end_time ? $this->end_time->format('H:i:s') : '23:59:59');
    }

    public function getTitleAttribute(): string
    {
        return $this->name ?? 'Acara Pernikahan';
    }

    /** Batas maksimal jam kerja aktual kru pada event ini (24 jam × jumlah hari). */
    public function getMaxAttendanceHoursAttribute(): int
    {
        return 24 * $this->duration_days;
    }

    /**
     * Daftar tanggal (Carbon startOfDay) pelaksanaan event yang beririsan dengan rentang [$from .. $to].
     *
     * @return list<Carbon>
     */
    public function datesWithin($from, $to): array
    {
        if (! $this->event_date) {
            return [];
        }

        $cursor = $this->event_date->copy()->startOfDay()->max(Carbon::parse($from)->startOfDay());
        $limit = ($this->end_date ?? $this->event_date)->copy()->startOfDay()->min(Carbon::parse($to)->startOfDay());
        $dates = [];

        while ($cursor->lte($limit)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        return $dates;
    }

    /**
     * Menggabungkan tanggal + jam jadwal menjadi [Carbon $start, ?Carbon $end]
     * dan memvalidasi bahwa jadwal berada ketat dalam rentang [event_date .. end_date].
     *
     * @return array{0: Carbon, 1: ?Carbon}
     */
    public function resolveScheduleWindow(
        ?string $startDate,
        ?string $startTime,
        ?string $endDate = null,
        ?string $endTime = null,
        ?string $label = null
    ): array {
        $baseStartDate = $this->event_date?->toDateString() ?? now()->toDateString();
        $resolvedStartDate = $startDate ?: $baseStartDate;
        $resolvedStartTime = $startTime ?: '09:00';
        $resolvedEndDate = $endDate ?: $resolvedStartDate;

        $start = Carbon::parse("{$resolvedStartDate} {$resolvedStartTime}");
        $end = ($endTime !== null && $endTime !== '')
            ? Carbon::parse("{$resolvedEndDate} {$endTime}")
            : null;

        $subject = $label ? "jadwal {$label}" : 'jadwal';

        if ($end && $end->lte($start)) {
            throw ValidationException::withMessages([
                'schedule' => ["Waktu selesai {$subject} harus setelah waktu mulai."],
            ]);
        }

        if ($this->event_date) {
            $eventStart = $this->event_date->copy()->startOfDay();
            $eventEnd = ($this->end_date ?? $this->event_date)->copy()->endOfDay();

            if ($start->lt($eventStart) || $start->gt($eventEnd) || ($end && $end->gt($eventEnd))) {
                throw ValidationException::withMessages([
                    'schedule' => ["Jadwal " . ($label ? "{$label} " : '') . "harus berada di dalam rentang tanggal acara ({$this->date_label})."],
                ]);
            }
        }

        return [$start, $end];
    }

    public static function normalizeStatus(?string $status): ?string
    {
        if ($status === null) {
            return null;
        }

        return match ($status) {
            'scheduled' => 'upcoming',
            'draft', 'upcoming', 'ongoing', 'completed', 'cancelled' => $status,
            default => null,
        };
    }

    public static function syncAutomaticStatus(): int
    {
        $updated = 0;
        $now = now();

        foreach (self::whereNotIn('status', ['cancelled'])->get() as $event) {
            $resolvedStatus = $event->resolveAutomaticStatus($now);

            if ($resolvedStatus !== null && $resolvedStatus !== $event->status) {
                $event->status = $resolvedStatus;
                $event->saveQuietly();
                $updated++;
            }
        }

        return $updated;
    }

    public function canBeCompleted(): bool
    {
        if ($this->status === 'cancelled' || $this->status === 'draft') {
            return false;
        }

        if (! $this->event_date) {
            return false;
        }

        if (now()->lt($this->end_date_time)) {
            return false;
        }

        return ! $this->schedules()->where('status', 'pending')->exists();
    }

    public function resolveAutomaticStatus(?Carbon $now = null): ?string
    {
        $now ??= now();

        $currentStatus = self::normalizeStatus($this->status) ?? $this->status;

        if ($currentStatus === 'cancelled') {
            return 'cancelled';
        }

        if ($currentStatus === 'draft') {
            return 'draft';
        }

        if ($currentStatus === 'completed') {
            return 'completed';
        }

        if (! $this->event_date) {
            return $currentStatus;
        }

        $startDateTime = Carbon::parse($this->event_date)->setTimeFromTimeString($this->start_time ? $this->start_time->format('H:i:s') : '00:00:00');
        $endDateTime = $this->end_date_time;

        if ($now->lt($startDateTime)) {
            return 'upcoming';
        }

        if ($now->lt($endDateTime)) {
            return 'ongoing';
        }

        return 'ongoing';
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function publicEvent()
    {
        return $this->hasOne(PublicEvent::class, 'event_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function eventMembers()
    {
        return $this->hasMany(EventMember::class);
    }

    public function members()
    {
        return $this->belongsToMany(Member::class, 'event_members')
            ->withPivot('role', 'notes', 'status')
            ->withTimestamps();
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }
    public function getEffectiveStartTimeAttribute(): ?string
    {
        $stored = $this->attributes['start_time'] ?? null;

        if ($stored) {
            return $stored;
        }

        $val = $this->schedules()
            ->whereNotNull('start_time')
            ->orderBy('start_time')
            ->value('start_time');

        return $val ? Carbon::parse($val)->format('H:i:s') : null;
    }

    public function getEffectiveEndTimeAttribute(): ?string
    {
        $stored = $this->attributes['end_time'] ?? null;

        if ($stored) {
            return $stored;
        }

        $val = $this->schedules()
            ->whereNotNull('end_time')
            ->orderByDesc('end_time')
            ->value('end_time');

        return $val ? Carbon::parse($val)->format('H:i:s') : null;
    }

    public function getEffectiveTimeRangeAttribute(): ?string
    {
        $start = $this->effective_start_time;
        $end = $this->effective_end_time;

        if (! $start && ! $end) {
            return null;
        }

        if ($start && $end) {
            return date('H:i', strtotime($start)) . ' - ' . date('H:i', strtotime($end)) . ' WIB';
        }

        return $start ? date('H:i', strtotime($start)) . ' WIB' : date('H:i', strtotime($end)) . ' WIB';
    }

    /**
     * Seluruh vendor yang terlibat di acara ini (dari jadwal/rundown, paket acara, atau paket booking).
     */
    public function getAllVendorsAttribute()
    {
        $vendors = collect();

        if ($this->relationLoaded('schedules')) {
            $vendors = $vendors->merge($this->schedules->pluck('vendor')->filter());
        } else {
            $vendors = $vendors->merge($this->schedules()->with('vendor.category')->get()->pluck('vendor')->filter());
        }

        if ($this->relationLoaded('package') && $this->package) {
            $vendors = $vendors->merge($this->package->vendors ?? []);
        } elseif ($this->package_id) {
            $vendors = $vendors->merge($this->package()->with('vendors.category')->first()?->vendors ?? []);
        }

        if ($this->relationLoaded('booking') && $this->booking?->package) {
            $vendors = $vendors->merge($this->booking->package->vendors ?? []);
        }

        return $vendors->unique('id')->values();
    }
}
