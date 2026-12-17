<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingsProfileTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function pengguna_bisa_mengganti_namanya(): void
    {
        $user = User::factory()->piket()->create(['name' => 'Nama Lama']);

        $this->actingAs($user)
            ->put(route('settings.profile'), ['name' => '  Nama Baru  '])
            ->assertRedirect()
            ->assertSessionHas('profile_status');

        $this->assertSame('Nama Baru', $user->refresh()->name);
    }

    #[Test]
    public function nama_wajib_diisi(): void
    {
        $user = User::factory()->piket()->create(['name' => 'Nama Lama']);

        $this->actingAs($user)
            ->put(route('settings.profile'), ['name' => ''])
            ->assertSessionHasErrorsIn('profile', 'name');

        $this->assertSame('Nama Lama', $user->refresh()->name);
    }

    #[Test]
    public function nama_tidak_boleh_sama_dengan_akun_lain(): void
    {
        User::factory()->ketua()->create(['name' => 'Ketua Piket']);
        $user = User::factory()->piket()->create(['name' => 'Tim Piket']);

        $this->actingAs($user)
            ->put(route('settings.profile'), ['name' => 'Ketua Piket'])
            ->assertSessionHasErrorsIn('profile', 'name');

        $this->assertSame('Tim Piket', $user->refresh()->name);
    }

    #[Test]
    public function nama_sendiri_boleh_disimpan_ulang(): void
    {
        $user = User::factory()->piket()->create(['name' => 'Tim Piket']);

        $this->actingAs($user)
            ->put(route('settings.profile'), ['name' => 'Tim Piket'])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function halaman_pengaturan_menampilkan_tombol_edit_nama(): void
    {
        $this->actingAs(User::factory()->piket()->create())
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('id="nameEdit"', false)
            ->assertSee('id="nameForm"', false);
    }

    #[Test]
    public function tamu_tidak_bisa_mengganti_nama(): void
    {
        $this->put(route('settings.profile'), ['name' => 'X'])->assertRedirect(route('login'));
    }
}
