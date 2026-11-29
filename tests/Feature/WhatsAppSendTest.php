<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\WaTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppSendTest extends TestCase
{
    use RefreshDatabase;

    private function guest(string $name, ?string $phone = '08123456789'): Guest
    {
        return Guest::create([
            'name' => $name,
            'phone' => $phone,
            'invitation_count' => 2,
            'unique_code' => Guest::fullCode(strtoupper(Str::random(6))),
            'qr_token' => Str::random(64),
            'rsvp_status' => 'pending',
            'checkin_status' => 'not_arrived',
        ]);
    }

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

    public function test_starter_templates_exist(): void
    {
        $this->assertSame(
            ['Pengantin', 'Orang Tua Sasqia', 'Orang Tua Rian'],
            WaTemplate::ordered()->pluck('name')->all()
        );
        $this->assertStringContainsString('{link}', WaTemplate::first()->body);
    }

    public function test_admin_marks_and_unmarks_a_guest_as_sent(): void
    {
        $guest = $this->guest('Budi');
        $template = WaTemplate::where('name', 'Orang Tua Rian')->first();
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->postJson(route('admin.guests.wa', $guest), ['sent' => true, 'template_id' => $template->id])
            ->assertOk()
            ->assertJson(['sent' => true, 'sent_as' => 'Orang Tua Rian']);

        $guest->refresh();
        $this->assertNotNull($guest->wa_sent_at);
        $this->assertSame('Orang Tua Rian', $guest->wa_sent_as);

        $this->actingAs($admin)
            ->postJson(route('admin.guests.wa', $guest), ['sent' => false])
            ->assertOk()
            ->assertJson(['sent' => false]);

        $guest->refresh();
        $this->assertNull($guest->wa_sent_at);
        $this->assertNull($guest->wa_sent_as);
    }

    public function test_petugas_cannot_use_whatsapp_features(): void
    {
        $guest = $this->guest('Budi');
        $petugas = $this->user('petugas');

        $this->actingAs($petugas)
            ->postJson(route('admin.guests.wa', $guest), ['sent' => true])
            ->assertStatus(403);
        $this->assertNull($guest->fresh()->wa_sent_at);

        $this->actingAs($petugas)->get(route('admin.wa-templates.index'))->assertStatus(403);
    }

    public function test_guest_list_filters_by_whatsapp_status_and_shows_send_text(): void
    {
        $sent = $this->guest('Sudah Dikirim');
        $sent->update(['wa_sent_at' => now(), 'wa_sent_as' => 'Pengantin']);
        $this->guest('Belum Dikirim', null);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('admin.guests.index', ['wa' => 'unsent']))
            ->assertOk()
            ->assertSee('Belum Dikirim')
            ->assertDontSee('Sudah Dikirim');

        $this->actingAs($admin)->get(route('admin.guests.index', ['wa' => 'sent']))
            ->assertOk()
            ->assertSee('Sudah Dikirim')
            ->assertDontSee('Belum Dikirim');

        $this->actingAs($admin)->get(route('admin.guests.index', ['q' => 'belum']))
            ->assertOk()
            ->assertSee('Belum Dikirim')
            ->assertDontSee('Sudah Dikirim');
    }

    public function test_guest_list_still_works_without_templates(): void
    {
        WaTemplate::query()->delete();
        $this->guest('Budi');

        $this->actingAs($this->user('admin'))->get(route('admin.guests.index'))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Belum ada template WA');
    }

    public function test_dashboard_shows_whatsapp_progress(): void
    {
        $this->guest('A')->update(['wa_sent_at' => now()]);
        $this->guest('B');

        $this->actingAs($this->user('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Undangan WA Terkirim')
            ->assertSee('1 / 2');
    }

    public function test_admin_manages_templates(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('admin.wa-templates.index'))->assertOk()->assertSee('Orang Tua Sasqia');

        $this->actingAs($admin)
            ->post(route('admin.wa-templates.store'), ['name' => 'Saudara', 'body' => 'Halo {nama} {link}'])
            ->assertRedirect(route('admin.wa-templates.index'));
        $template = WaTemplate::where('name', 'Saudara')->firstOrFail();
        $this->assertSame(4, $template->sort_order);

        $this->actingAs($admin)
            ->put(route('admin.wa-templates.update', $template), ['name' => 'Saudara Rian', 'body' => 'Hai {nama}'])
            ->assertRedirect(route('admin.wa-templates.index'));
        $this->assertSame('Hai {nama}', $template->fresh()->body);

        $this->actingAs($admin)
            ->post(route('admin.wa-templates.store'), ['name' => '', 'body' => ''])
            ->assertSessionHasErrors(['name', 'body']);

        $this->actingAs($admin)
            ->delete(route('admin.wa-templates.destroy', $template))
            ->assertRedirect(route('admin.wa-templates.index'));
        $this->assertNull($template->fresh());
    }
}
