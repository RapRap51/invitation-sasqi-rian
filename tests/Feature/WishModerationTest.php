<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WishModerationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $user = new User();
        $user->forceFill([
            'name' => ucfirst($role),
            'email' => $role . '@example.test',
            'password' => bcrypt('secret-test'),
            'role' => $role,
        ])->save();

        return $user;
    }

    private function wish(string $name, string $message): Wish
    {
        $guest = Guest::create([
            'name' => 'Tamu ' . $name,
            'invitation_count' => 1,
            'unique_code' => Guest::fullCode(strtoupper(Str::random(6))),
            'qr_token' => Str::random(64),
            'rsvp_status' => 'pending',
            'checkin_status' => 'not_arrived',
        ]);

        return Wish::create(['guest_id' => $guest->id, 'name' => $name, 'message' => $message]);
    }

    public function test_admin_sees_and_searches_wishes(): void
    {
        $this->wish('Budi', 'Selamat menempuh hidup baru');
        $this->wish('Spammer', 'Kata-kata kasar');
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('admin.wishes.index'))
            ->assertOk()
            ->assertSee('Selamat menempuh hidup baru')
            ->assertSee('Kata-kata kasar');

        $this->actingAs($admin)->get(route('admin.wishes.index', ['q' => 'kasar']))
            ->assertOk()
            ->assertSee('Kata-kata kasar')
            ->assertDontSee('Selamat menempuh hidup baru');
    }

    public function test_admin_deletes_a_wish_and_it_disappears_from_invitations(): void
    {
        $bad = $this->wish('Spammer', 'Kata-kata kasar');
        $good = $this->wish('Budi', 'Selamat ya');
        $code = $good->guest->short_code;

        $this->actingAs($this->user('admin'))
            ->deleteJson(route('admin.wishes.destroy', $bad))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull($bad->fresh());

        $this->getJson(route('wishes.list', $code))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.message', 'Selamat ya');
    }

    public function test_admin_deletes_several_wishes_at_once(): void
    {
        $a = $this->wish('A', 'spam 1');
        $b = $this->wish('B', 'spam 2');
        $keep = $this->wish('C', 'Selamat');

        $this->actingAs($this->user('admin'))
            ->postJson(route('admin.wishes.bulk-destroy'), ['ids' => [$a->id, $b->id]])
            ->assertOk()
            ->assertJson(['deleted' => 2]);

        $this->assertSame([$keep->id], Wish::pluck('id')->all());
    }

    public function test_petugas_cannot_manage_wishes(): void
    {
        $wish = $this->wish('Budi', 'Selamat');
        $petugas = $this->user('petugas');

        $this->actingAs($petugas)->get(route('admin.wishes.index'))->assertStatus(403);
        $this->actingAs($petugas)->deleteJson(route('admin.wishes.destroy', $wish))->assertStatus(403);
        $this->assertNotNull($wish->fresh());
    }
}
