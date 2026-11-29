<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Admin melihat total orang diundang vs total orang yang akan hadir menurut RSVP.
 */
class PeopleTotalsTest extends TestCase
{
    use RefreshDatabase;

    private function guest(string $name, int $invited, ?string $attendance = null, int $quantity = 0): Guest
    {
        $guest = Guest::create([
            'name' => $name,
            'phone' => '0812' . random_int(100000, 999999),
            'invitation_count' => $invited,
            'unique_code' => Guest::fullCode(strtoupper(Str::random(6))),
            'qr_token' => Str::random(64),
            'rsvp_status' => $attendance === 'Hadir' ? 'confirmed' : ($attendance ? 'declined' : 'pending'),
            'checkin_status' => 'not_arrived',
        ]);
        if ($attendance) {
            Rsvp::create(['guest_id' => $guest->id, 'attendance' => $attendance, 'quantity' => $quantity]);
        }

        return $guest;
    }

    private function admin(): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('secret-test'),
            'role' => 'admin',
        ])->save();

        return $user;
    }

    private function seedGuests(): void
    {
        $this->guest('Andi', 2, 'Hadir', 4);       // bawa 2 tambahan
        $this->guest('Budi', 2, 'Hadir', 1);
        $this->guest('Citra', 1, 'Tidak Hadir', 0);
        $this->guest('Dewi', 3);                    // belum RSVP
    }

    public function test_totals_are_calculated_from_invites_and_rsvps(): void
    {
        $this->seedGuests();

        $this->assertSame(['invited' => 8, 'rsvp' => 5, 'extra' => 2], Guest::peopleTotals());
    }

    public function test_dashboard_shows_invited_and_rsvp_people(): void
    {
        $this->seedGuests();

        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Orang Diundang', '8'])
            ->assertSeeInOrder(['Orang Hadir (RSVP)', '5'])
            ->assertSee('+2 di luar undangan');
    }

    public function test_guest_list_shows_totals_and_rsvp_count_per_guest(): void
    {
        $this->seedGuests();

        $this->actingAs($this->admin())->get(route('admin.guests.index'))
            ->assertOk()
            ->assertSee('data-people-invited="8"', false)
            ->assertSee('data-people-rsvp="5"', false)
            ->assertSee('RSVP 4 orang');
    }
}
