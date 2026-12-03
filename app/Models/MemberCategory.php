<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MemberCategory extends Model
{
    public const TYPE_DIVISION = 'division';
    public const TYPE_POSITION = 'position';
    public const TYPE_SPECIALIZATION = 'specialization';

    public const TYPES = [
        self::TYPE_DIVISION,
        self::TYPE_POSITION,
        self::TYPE_SPECIALIZATION,
    ];

    public const TYPE_LABELS = [
        self::TYPE_DIVISION => 'Division',
        self::TYPE_POSITION => 'Position',
        self::TYPE_SPECIALIZATION => 'Specialization',
    ];

    public $timestamps = false;

    protected $fillable = [
        'type',
        'name',
    ];

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeDivisions(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_DIVISION);
    }

    public function scopePositions(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_POSITION);
    }

    public function scopeSpecializations(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_SPECIALIZATION);
    }

    /**
     * Ambil seluruh kategori member dalam 1 query lalu kelompokkan (grouping) berdasarkan `type`.
     *
     * @return Collection<string, Collection<int, self>>
     */
    public static function groupedOptions(): Collection
    {
        return static::query()
            ->orderBy('name')
            ->get()
            ->groupBy('type');
    }

    public function getLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? 'Kategori';
    }
}
