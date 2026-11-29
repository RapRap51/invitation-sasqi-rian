<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManualCheckinAjaxTest extends TestCase
{
    use RefreshDatabase;

    private function guest(string $name, string $code, ?string $phone = null, string $status = 'not_arrived'): Guest
    {
        return Guest::create([
            'name' => $name,
            'phone' => $phone,
            'invitation_count' => 2,
            'unique_code' => Guest::fullCode($code),
            'qr_token' => Str::random(64),
            'rsvp_status' => 'pending',
            'checkin_status' => $status,
        ]);
    }

    private function petugas(): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Petugas',
            'email' => 'petugas@example.test',
            'password' => bcrypt('secret-test'),
            'role' => 'petugas',
        ])->save();

        return $user;
    }

    public function test_live_search_returns_json_by_name_phone_or_code(): void
    {
        $budi = $this->guest('Budi Santoso', 'AB12CD', '0812555');
        $this->guest('Sari Dewi', 'XY98ZW', '0813777', 'arrived');
        $user = $this->petugas();

        $this->actingAs($user)
            ->getJson(route('admin.checkin.manual.search', ['search' => 'budi']))
            ->assertOk()
            ->assertJsonCount(1, 'guests')
            ->assertJsonPath('guests.0.name', 'Budi Santoso')
            ->assertJsonPath('guests.0.code', 'AB12CD')
            ->assertJsonPath('guests.0.arrived', false)
            ->assertJsonPath('guests.0.confirm_url', route('admin.checkin.confirm', $budi));

        $this->actingAs($user)
            ->getJson(route('admin.checkin.manual.search', ['search' => '0813']))
            ->assertJsonPath('guests.0.name', 'Sari Dewi')
            ->assertJsonPath('guests.0.arrived', true);

        $this->actingAs($user)
            ->getJson(route('admin.checkin.manual.search', ['search' => 'xy98']))
            ->assertJsonPath('guests.0.name', 'Sari Dewi');

        $this->actingAs($user)
            ->getJson(route('admin.checkin.manual.search', ['search' => 'tidak ada']))
            ->assertOk()
            ->assertJsonCount(0, 'guests');
    }

    public function test_page_without_javascript_still_searches(): void
    {
        $this->guest('Budi Santoso', 'AB12CD');

        $this->actingAs($this->petugas())
            ->get(route('admin.checkin.manual.search', ['search' => 'budi']))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_ajax_checkin_marks_guest_and_rejects_second_checkin(): void
    {
        $guest = $this->guest('Budi Santoso', 'AB12CD');
        $user = $this->petugas();

        $this->actingAs($user)
            ->postJson(route('admin.checkin.confirm', $guest))
            ->assertOk()
            ->assertJson(['success' => true, 'arrived' => true]);

        $this->assertSame('arrived', $guest->fresh()->checkin_status);
        $this->assertSame(1, $guest->checkin()->count());

        $this->actingAs($user)
            ->postJson(route('admin.checkin.confirm', $guest))
            ->assertStatus(409)
            ->assertJson(['success' => false, 'arrived' => true]);

        $this->assertSame(1, $guest->checkin()->count());
    }
}
