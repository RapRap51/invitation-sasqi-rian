<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Rsvp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Jumlah tamu RSVP: bawaan sesuai undangan, tapi tamu boleh menambah
 * sampai Guest::MAX_ATTENDEES orang.
 */
class RsvpCountTest extends TestCase
{
    use RefreshDatabase;

    private function guest(int $count = 2): Guest
    {
        return Guest::create([
            'name' => 'Tamu Uji',
            'phone' => '0800',
            'invitation_count' => $count,
            'unique_code' => Guest::fullCode('AB12CD'),
            'qr_token' => Str::random(64),
            'rsvp_status' => 'pending',
            'checkin_status' => 'not_arrived',
        ]);
    }

    private function rsvp(int $jumlah, string $kehadiran = 'Hadir')
    {
        return $this->post(route('rsvp.store', ['code' => 'AB12CD']), [
            'nama' => 'Tamu Uji',
            'kehadiran' => $kehadiran,
            'jumlah' => $jumlah,
        ]);
    }

    public function test_form_defaults_to_invited_count_and_offers_more(): void
    {
        $this->guest(2);

        $html = $this->get(route('invitation.show', ['code' => 'AB12CD']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="2"[^>]*selected/', $html);
        $this->assertStringContainsString('<option value="' . Guest::MAX_ATTENDEES . '"', $html);
        $this->assertStringNotContainsString('<option value="' . (Guest::MAX_ATTENDEES + 1) . '"', $html);
    }

    public function test_guest_can_bring_more_people_than_invited(): void
    {
        $guest = $this->guest(2);

        $this->rsvp(4)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(4, Rsvp::where('guest_id', $guest->id)->value('quantity'));
    }

    public function test_count_above_maximum_is_rejected(): void
    {
        $guest = $this->guest(2);

        $this->rsvp(Guest::MAX_ATTENDEES + 1)->assertSessionHasErrors('jumlah');

        $this->assertNull(Rsvp::where('guest_id', $guest->id)->first());
    }

    public function test_previous_answer_is_preselected(): void
    {
        $guest = $this->guest(2);
        $this->rsvp(3);

        $html = $this->get(route('invitation.show', ['code' => 'AB12CD']))->getContent();

        $this->assertMatchesRegularExpression('/<option value="3"[^>]*selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="2"[^>]*selected/', $html);
    }
}
