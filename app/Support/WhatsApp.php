<?php

namespace App\Support;

use App\Models\Guest;

/**
 * Bantuan kirim undangan lewat WhatsApp.
 * Pesan dibuka di WhatsApp lewat link; admin tetap menekan "Kirim" sendiri.
 */
class WhatsApp
{
    /** Isian yang bisa dipakai di template pesan. */
    public const PLACEHOLDERS = [
        '{nama}' => 'Nama tamu',
        '{link}' => 'Link undangan pribadi',
        '{jumlah}' => 'Jumlah orang',
        '{kode}' => 'Kode undangan',
    ];

    /**
     * Ubah nomor HP ke format internasional tanpa tanda: 0812… / +62 812… → 62812….
     * Mengembalikan null kalau tidak ada angka.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /** Isi template dengan data tamu. */
    public static function render(string $body, Guest $guest): string
    {
        return strtr($body, [
            '{nama}' => $guest->name,
            '{link}' => route('invitation.show', $guest->short_code),
            '{jumlah}' => (string) $guest->invitation_count,
            '{kode}' => $guest->short_code,
        ]);
    }
}
