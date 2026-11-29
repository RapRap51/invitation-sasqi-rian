<?php

namespace Tests\Unit;

use App\Models\Guest;
use App\Support\WhatsApp;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    public function test_phone_numbers_are_normalised_to_international_format(): void
    {
        $this->assertSame('628123456789', WhatsApp::normalizePhone('0812-3456 789'));
        $this->assertSame('62812', WhatsApp::normalizePhone('+62 812'));
        $this->assertSame('62812', WhatsApp::normalizePhone('812'));
        $this->assertSame('6281234', WhatsApp::normalizePhone('(62) 81234'));
        $this->assertNull(WhatsApp::normalizePhone(''));
        $this->assertNull(WhatsApp::normalizePhone(null));
        $this->assertNull(WhatsApp::normalizePhone('-'));
    }

    public function test_template_placeholders_are_filled_for_a_guest(): void
    {
        $guest = new Guest([
            'name' => 'Budi & Keluarga',
            'invitation_count' => 3,
            'unique_code' => Guest::fullCode('AB12CD'),
        ]);

        $text = WhatsApp::render("Halo {nama}\n{link}\n{jumlah} orang, kode {kode}", $guest);

        $this->assertSame(
            "Halo Budi & Keluarga\n" . route('invitation.show', 'AB12CD') . "\n3 orang, kode AB12CD",
            $text
        );
    }
}
