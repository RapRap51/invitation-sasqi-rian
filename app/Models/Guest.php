<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Guest extends Model
{
    /**
     * Awalan kode undangan (NT = NodeTone).
     * Kode lengkap: NT-XXXXXX, kode pendek di URL: XXXXXX.
     */
    public const CODE_PREFIX = 'NT-';

    /**
     * Batas jumlah orang yang boleh dipilih tamu saat RSVP
     * (tamu boleh membawa lebih dari jumlah undangan, sampai batas ini).
     */
    public const MAX_ATTENDEES = 5;

    /**
     * Pilihan jumlah tamu di form RSVP: 1 sampai batas, minimal sebanyak jumlah undangan.
     */
    public function maxAttendees(): int
    {
        return max(self::MAX_ATTENDEES, (int) $this->invitation_count);
    }

    /**
     * Ringkasan jumlah orang untuk admin:
     * - invited: total orang sesuai undangan di daftar tamu
     * - rsvp:    total orang yang menyatakan hadir lewat RSVP
     * - extra:   orang tambahan di luar jumlah undangan (tamu yang membawa lebih)
     */
    public static function peopleTotals(): array
    {
        $attending = Rsvp::query()
            ->join('guests', 'guests.id', '=', 'rsvps.guest_id')
            ->where('rsvps.attendance', 'Hadir')
            ->get(['rsvps.quantity', 'guests.invitation_count']);

        return [
            'invited' => (int) self::sum('invitation_count'),
            'rsvp' => (int) $attending->sum('quantity'),
            'extra' => (int) $attending->sum(fn ($r) => max(0, $r->quantity - $r->invitation_count)),
        ];
    }

    /**
     * Ubah kode pendek (dari URL atau QR) menjadi kode lengkap di database.
     */
    public static function fullCode(string $shortCode): string
    {
        return self::CODE_PREFIX . strtoupper(trim($shortCode));
    }

    /**
     * Kode pendek tanpa awalan, dipakai di URL undangan dan QR.
     */
    public function getShortCodeAttribute(): string
    {
        return Str::after($this->unique_code, self::CODE_PREFIX);
    }

    protected $fillable = [
        'name',
        'phone',
        'invitation_count',
        'unique_code',
        'qr_token',
        'rsvp_status',
        'checkin_status',
        'wa_sent_at',
        'wa_sent_as',
    ];

    protected $casts = [
        'wa_sent_at' => 'datetime',
    ];

    public function rsvp(): HasOne
    {
        return $this->hasOne(Rsvp::class);
    }

    public function checkin(): HasOne
    {
        return $this->hasOne(Checkin::class);
    }

    public function wishes(): HasMany
    {
    return $this->hasMany(Wish::class);
    }
}