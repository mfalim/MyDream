<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'member_code',
        'name',
        'call_sign',
        'phone',
        'email',
        'domicile',
        'division_id',
        'position_id',
        'specialization_id',
        'certification',
        'ht_code',
        'emergency_name',
        'emergency_phone',
        'daily_fee',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'status',
    ];

    protected $with = [
        'divisionCategory',
        'positionCategory',
        'specializationCategory',
    ];

    protected $appends = [
        'division',
        'position',
        'specialization',
    ];

    protected $hidden = [
        'divisionCategory',
        'positionCategory',
        'specializationCategory',
    ];

    protected $casts = [
        'division_id' => 'integer',
        'position_id' => 'integer',
        'specialization_id' => 'integer',
        'daily_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $member) {
            if (empty($member->member_code)) {
                $member->member_code = self::generateMemberCode();
            }
        });
    }

    public static function generateMemberCode(): string
    {
        $lastMember = self::query()
            ->whereNotNull('member_code')
            ->orderByDesc('id')
            ->first();

        $sequence = 1;

        if ($lastMember && $lastMember->member_code) {
            $digits = preg_replace('/\D+/', '', (string) $lastMember->member_code);

            if ($digits !== '') {
                $sequence = (int) $digits + 1;
            }
        }

        $candidate = 'MBR' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        $counter = 1;

        while (self::query()->where('member_code', $candidate)->exists() && $counter <= 1000) {
            $sequence++;
            $candidate = 'MBR' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $counter++;
        }

        return $candidate;
    }

    public function getDivisionAttribute(): ?string
    {
        return $this->divisionCategory?->name;
    }

    public function getPositionAttribute(): ?string
    {
        return $this->positionCategory?->name;
    }

    public function getSpecializationAttribute(): ?string
    {
        return $this->specializationCategory?->name;
    }

    public function getFormattedBankAccountAttribute(): ?string
    {
        if (! $this->bank_name && ! $this->bank_account_number) {
            return null;
        }

        return trim(($this->bank_name ?: 'Bank') . ' ' . ($this->bank_account_number ?: '-') . ($this->bank_account_holder ? ' a.n. ' . $this->bank_account_holder : ''));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function divisionCategory()
    {
        return $this->belongsTo(MemberCategory::class, 'division_id');
    }

    public function positionCategory()
    {
        return $this->belongsTo(MemberCategory::class, 'position_id');
    }

    public function specializationCategory()
    {
        return $this->belongsTo(MemberCategory::class, 'specialization_id');
    }

    public function events()
    {
        return $this->belongsToMany(Event::class, 'event_members')
            ->withPivot('role', 'notes', 'status')
            ->withTimestamps();
    }
}
