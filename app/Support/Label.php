<?php

namespace App\Support;

/**
 * Terjemahan label tampilan (bahasa Indonesia) untuk nilai status/enum.
 * Nilai di database TIDAK berubah, hanya teks yang ditampilkan.
 */
class Label
{
    private const STATUS = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'verified' => 'Terverifikasi',
        'initiated' => 'Diproses',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'paid' => 'Lunas',
        'dp_paid' => 'DP Dibayar',
        'unpaid' => 'Belum Dibayar',
        'awaiting_verification' => 'Menunggu Verifikasi',
        'completed' => 'Selesai',
        'finished' => 'Selesai',
        'upcoming' => 'Akan Datang',
        'scheduled' => 'Terjadwal',
        'ongoing' => 'Berlangsung',
        'cancelled' => 'Dibatalkan',
        'draft' => 'Draf',
    ];

    private const ATTENDANCE = [
        'present' => 'Hadir',
        'full_day' => 'Sehari Penuh',
        'half_day' => 'Setengah Hari',
        'briefing' => 'Briefing',
        'late' => 'Terlambat',
        'absent' => 'Tidak Hadir',
    ];

    private const EVENT_TYPE = [
        'ceremony' => 'Akad / Upacara',
        'reception' => 'Resepsi',
        'engagement' => 'Lamaran',
    ];

    public static function status(?string $value): string
    {
        return self::pick(self::STATUS, $value);
    }

    public static function attendance(?string $value): string
    {
        return self::pick(self::ATTENDANCE, $value);
    }

    public static function eventType(?string $value): string
    {
        return self::pick(self::EVENT_TYPE, $value);
    }

    private static function pick(array $map, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $key = strtolower($value);

        return $map[$key] ?? ucfirst(str_replace('_', ' ', $value));
    }
}
