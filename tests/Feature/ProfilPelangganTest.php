<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilPelangganTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran = 'pelanggan', array $atribut = []): User
    {
        return User::create(array_merge([
            'nama_lengkap' => 'Budi Pendaki',
            'email' => 'budi.'.uniqid().'@rimbacamp.test',
            'no_hp' => '081234567890',
            'nik' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
        ], $atribut));
    }

    public function test_tamu_dialihkan_ke_halaman_masuk(): void
    {
        $this->get(route('pelanggan.profil.edit'))
            ->assertRedirect(route('login'));

        $this->put(route('pelanggan.profil.update'), [
            'nama_lengkap' => 'Anonim',
        ])->assertRedirect(route('login'));
    }

    public function test_admin_dan_petugas_ditolak_mengakses_profil_pelanggan(): void
    {
        $admin = $this->buatPengguna('admin');
        $petugas = $this->buatPengguna('petugas');

        $this->actingAs($admin)
            ->get(route('pelanggan.profil.edit'))
            ->assertForbidden();

        $this->actingAs($petugas)
            ->put(route('pelanggan.profil.update'), [
                'nama_lengkap' => 'Petugas',
            ])
            ->assertForbidden();
    }

    public function test_pelanggan_dapat_melihat_dan_memperbarui_profil_serta_nik(): void
    {
        $pelanggan = $this->buatPengguna('pelanggan', [
            'email' => 'pelanggan@rimbacamp.test',
        ]);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.profil.edit'))
            ->assertOk()
            ->assertSee('Akun &amp; Profil', false)
            ->assertSee($pelanggan->nama_lengkap)
            ->assertSee($pelanggan->email);

        $respons = $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.update'), [
                'nama_lengkap' => 'Budi Santoso',
                'nik' => '3273011234567890',
                'no_hp' => '085612345678',
                // Upaya mass-assignment & IDOR yang harus diabaikan
                'peran' => 'admin',
                'email' => 'diretas@rimbacamp.test',
                'user_id' => 999,
            ]);

        $respons->assertRedirect()
            ->assertSessionHas('sukses_profil');

        $pelanggan->refresh();

        $this->assertSame('Budi Santoso', $pelanggan->nama_lengkap);
        $this->assertSame('3273011234567890', $pelanggan->nik);
        $this->assertSame('085612345678', $pelanggan->no_hp);
        $this->assertSame('pelanggan', $pelanggan->peran);
        $this->assertSame('pelanggan@rimbacamp.test', $pelanggan->email);
    }

    public function test_validasi_nik_harus_16_digit_dan_unik(): void
    {
        $pelangganLain = $this->buatPengguna('pelanggan', [
            'nik' => '3273019999999999',
        ]);
        $pelanggan = $this->buatPengguna('pelanggan');

        // NIK bukan 16 digit
        $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.update'), [
                'nama_lengkap' => 'Budi Pendaki',
                'nik' => '12345',
            ])
            ->assertSessionHasErrors(['nik'], null, 'updateProfile');

        // NIK sudah dipakai pengguna lain
        $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.update'), [
                'nama_lengkap' => 'Budi Pendaki',
                'nik' => $pelangganLain->nik,
            ])
            ->assertSessionHasErrors(['nik'], null, 'updateProfile');
    }

    public function test_pelanggan_dapat_mengubah_kata_sandi_dengan_verifikasi_sandi_lama(): void
    {
        $pelanggan = $this->buatPengguna('pelanggan');

        // Kata sandi saat ini salah -> ditolak pada bag updatePassword
        $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.password'), [
                'current_password' => 'salah-total',
                'password' => 'sandiBaru2026',
                'password_confirmation' => 'sandiBaru2026',
            ])
            ->assertSessionHasErrors(['current_password'], null, 'updatePassword');

        // Kata sandi baru terlalu pendek / tidak cocok -> ditolak
        $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.password'), [
                'current_password' => 'rahasia123',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['password'], null, 'updatePassword');

        // Berhasil ubah kata sandi
        $this->actingAs($pelanggan)
            ->put(route('pelanggan.profil.password'), [
                'current_password' => 'rahasia123',
                'password' => 'SandiBaruAman2026',
                'password_confirmation' => 'SandiBaruAman2026',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses_password');

        $pelanggan->refresh();

        $this->assertTrue(Hash::check('SandiBaruAman2026', $pelanggan->password));
        $this->assertFalse(Hash::check('rahasia123', $pelanggan->password));
    }
}
