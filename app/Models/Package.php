<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'availability_date',
        'guest_capacity',
        'event_period',
        'photo',
        'is_featured',
    ];

    protected $casts = [
        'guest_capacity' => 'integer',
        'availability_date' => 'date',
        'is_featured' => 'boolean',
    ];

    protected $appends = [
        'price',
        'cover_photo',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $package) {
            if (empty($package->slug)) {
                $baseSlug = \Illuminate\Support\Str::slug($package->name);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }
                $package->slug = $slug;
            }
        });
    }

    public function getIsActiveAttribute(): bool
    {
        $vendors = $this->relationLoaded('vendors') ? $this->vendors : $this->vendors()->get();

        return $vendors->isNotEmpty() && ! $vendors->contains(fn ($v) => ! (bool) $v->is_open);
    }

    public function getPriceAttribute(): float
    {
        $vendors = $this->relationLoaded('vendors') ? $this->vendors : $this->vendors()->get();

        return (float) $vendors->sum('price');
    }

    /**
     * Foto sampul paket: prioritas foto paket sendiri, fallback ke foto vendor pertama dalam paket.
     */
    public function getCoverPhotoAttribute(): ?string
    {
        if ($this->photo) {
            return $this->photo;
        }

        if ($this->relationLoaded('vendors')) {
            return $this->vendors->flatMap(fn ($v) => $v->relationLoaded('photos') ? $v->photos->pluck('photo') : $v->photos()->pluck('photo'))->filter()->first();
        }

        return $this->vendors()->with('photos')->get()->flatMap(fn ($v) => $v->photos->pluck('photo'))->filter()->first();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function vendors()
    {
        return $this->belongsToMany(Vendor::class, 'package_vendor');
    }

    public function scopeAvailableForBooking(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q) {
                $q->whereNull('availability_date')
                    ->orWhereDate('availability_date', '<=', now()->toDateString());
            })
            ->whereHas('vendors')
            ->whereDoesntHave('vendors', fn (Builder $vendors) => $vendors->where('is_open', false));
    }
}
