<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pencarian tidak membedakan huruf besar/kecil, spasi berlebih diabaikan,
 * dan % / _ dicari sebagai huruf biasa (bukan wildcard).
 */
class SearchCaseTest extends TestCase
{
    use RefreshDatabase;

    private function guest(string $name, string $code = null): Guest
    {
        return Guest::create([
            'name' => $name,
            'phone' => '0812' . random_int(100000, 999999),
            'invitation_count' => 1,
            'unique_code' => Guest::fullCode($code ?? strtoupper(Str::random(6))),
            'qr_token' => Str::random(64),
            'rsvp_status' => 'pending',
            'checkin_status' => 'not_arrived',
        ]);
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

    public function test_manual_checkin_search_ignores_case_and_extra_spaces(): void
    {
        $this->guest('Budi Santoso Wijaya', 'AB12CD');
        $this->guest('Sari Dewi');
        $admin = $this->admin();

        foreach (['budi santoso', 'BUDI', 'bUdI   sAnToSo', '  santoso wijaya ', 'ab12cd'] as $term) {
            $this->actingAs($admin)
                ->getJson(route('admin.checkin.manual.search', ['search' => $term]))
                ->assertOk()
                ->assertJsonCount(1, 'guests')
                ->assertJsonPath('guests.0.name', 'Budi Santoso Wijaya');
        }
    }

    public function test_percent_and_underscore_are_not_wildcards(): void
    {
        $this->guest('Budi Santoso');
        $this->guest('Diskon_100%');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.checkin.manual.search', ['search' => '%%']))
            ->assertJsonCount(0, 'guests');

        $this->actingAs($admin)
            ->getJson(route('admin.checkin.manual.search', ['search' => 'n_1']))
            ->assertJsonCount(1, 'guests')
            ->assertJsonPath('guests.0.name', 'Diskon_100%');
    }

    public function test_guest_list_and_wishes_search_ignore_case(): void
    {
        $guest = $this->guest('Andi Pratama');
        $this->guest('Sari Dewi');
        Wish::create(['guest_id' => $guest->id, 'name' => 'Keluarga Besar', 'message' => 'Selamat Menempuh Hidup Baru']);
        Wish::create(['guest_id' => $guest->id, 'name' => 'Teman Kantor', 'message' => 'Barakallah']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.guests.index', ['q' => 'ANDI   pratama']))
            ->assertOk()->assertSee('Andi Pratama')->assertDontSee('Sari Dewi');

        $this->actingAs($admin)->get(route('admin.wishes.index', ['q' => 'hidup BARU']))
            ->assertOk()->assertSee('Keluarga Besar')->assertDontSee('Teman Kantor');
    }
}
