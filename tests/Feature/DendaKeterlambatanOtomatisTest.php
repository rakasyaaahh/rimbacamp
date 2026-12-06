<?php

namespace Tests\Feature;

use App\Models\AlatCamping;
use App\Models\Denda;
use App\Models\DetailPenyewaan;
use App\Models\KategoriAlat;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DendaKeterlambatanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        return User::create([
            'nama_lengkap' => ucfirst($peran).' RimbaCamp',
            'email' => $peran.'.'.uniqid().'@rimbacamp.test',
            'no_hp' => '081234567890',
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
        ]);
    }

    private function buatPenyewaanSedangDisewa(User $pelanggan, string $tanggalSewa, string $tanggalKembali): Penyewaan
    {
        $kategori = KategoriAlat::create([
            'nama_kategori' => 'Tenda',
            'slug' => 'tenda-'.uniqid(),
        ]);

        $alat = AlatCamping::create([
            'kategori_id' => $kategori->id,
            'nama_alat' => 'Tenda Dome 4P',
            'slug' => 'tenda-dome-4p-'.uniqid(),
            'deskripsi' => 'Tenda kapasitas 4 orang.',
            'kelengkapan_standar' => 'Inner, Flysheet, Frame, Pasak',
            'harga_per_hari' => 50000,
            'stok_total' => 5,
        ]);

        $sewa = Penyewaan::create([
            'kode_booking' => 'RC-TELAT-'.uniqid(),
            'user_id' => $pelanggan->id,
            'tanggal_sewa' => $tanggalSewa,
            'tanggal_kembali' => $tanggalKembali,
            'tipe_pembayaran' => 'lunas',
            'payment_type' => 'full',
            'payment_status' => 'paid',
            'total_harga' => 100000,
            'jumlah_dibayar' => 100000,
            'status_sewa' => 'sedang_disewa',
            'is_offline' => false,
            'status_jaminan_ktp' => 'ditahan_di_toko',
        ]);

        DetailPenyewaan::create([
            'penyewaan_id' => $sewa->id,
            'alat_id' => $alat->id,
            'jumlah' => 2, // Tarif harian total = 2 * 50.000 = 100.000
            'harga_satuan' => 50000,
            'subtotal' => 200000,
        ]);

        return $sewa;
    }

    public function test_pengembalian_terlambat_otomatis_mencatat_denda_keterlambatan_dan_kerusakan_terpisah(): void
    {
        $admin = $this->buatPengguna('admin');
        $petugas = $this->buatPengguna('petugas');
        $pelanggan = $this->buatPengguna('pelanggan');

        $sewa = $this->buatPenyewaanSedangDisewa($pelanggan, '2026-12-01', '2026-12-03');

        // Admin mengatur nominal tetap Rp 30.000 / hari
        $this->actingAs($admin)
            ->put(route('admin.denda.aturan'), [
                'denda_telat_mode' => 'nominal_tetap',
                'denda_telat_nominal' => 30000,
            ])
            ->assertRedirect(route('admin.denda.index'));

        // Petugas memproses pengembalian pada 2026-12-06 (terlambat 3 hari) + kerusakan 10%
        $this->actingAs($petugas)
            ->patch(route('petugas.verifikasi.pengembalian', $sewa), [
                'tanggal_dikembalikan_aktual' => '2026-12-06',
                'persen_kerusakan' => 10,
                'status_bayar_denda' => 'lunas',
                'catatan_kondisi' => 'Pasak kurang 2 buah',
            ])
            ->assertRedirect(route('petugas.verifikasi.detail', $sewa->id));

        $sewa->refresh();

        $this->assertSame('selesai', $sewa->status_sewa);
        $this->assertSame('dikembalikan', $sewa->status_jaminan_ktp);
        $this->assertSame('2026-12-06', $sewa->tanggal_dikembalikan_aktual?->toDateString());
        $this->assertSame(3, $sewa->hari_terlambat);

        $dendaTelat = Denda::where('penyewaan_id', $sewa->id)->where('jenis_denda', 'keterlambatan')->first();
        $dendaRusak = Denda::where('penyewaan_id', $sewa->id)->where('jenis_denda', 'kerusakan')->first();

        $this->assertNotNull($dendaTelat);
        $this->assertSame(90000, (int) $dendaTelat->nominal_denda); // 3 hari * 30.000
        $this->assertStringContainsString('Terlambat 3 hari', $dendaTelat->keterangan);
        $this->assertSame('lunas', $dendaTelat->status_bayar);

        $this->assertNotNull($dendaRusak);
        // Nilai taksiran unit = 10 * 100.000 = 1.000.000; 10% = 100.000
        $this->assertSame(100000, (int) $dendaRusak->nominal_denda);
        $this->assertSame('lunas', $dendaRusak->status_bayar);

        // Halaman Pelanggan Sewa Saya menampilkan rincian terpisah
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.sewa-saya'))
            ->assertOk()
            ->assertSee('Denda Keterlambatan (3 hari)')
            ->assertSee('Denda Kerusakan');

        // Halaman Admin Kelola Denda mendukung filter jenis denda
        $this->actingAs($admin)
            ->get(route('admin.denda.index', ['jenis_denda' => 'keterlambatan']))
            ->assertOk()
            ->assertSee('Terlambat 3 hari')
            ->assertDontSee('Pasak kurang 2 buah');
    }

    public function test_pengembalian_tepat_waktu_tidak_membuat_denda_keterlambatan(): void
    {
        $petugas = $this->buatPengguna('petugas');
        $pelanggan = $this->buatPengguna('pelanggan');

        $sewa = $this->buatPenyewaanSedangDisewa($pelanggan, '2026-12-01', '2026-12-05');

        $this->actingAs($petugas)
            ->patch(route('petugas.verifikasi.pengembalian', $sewa), [
                'tanggal_dikembalikan_aktual' => '2026-12-05',
                'persen_kerusakan' => 0,
                'catatan_kondisi' => 'Lengkap dan kondisi baik',
            ])
            ->assertRedirect(route('petugas.verifikasi.detail', $sewa->id));

        $sewa->refresh();

        $this->assertSame('selesai', $sewa->status_sewa);
        $this->assertSame(0, $sewa->hari_terlambat);
        $this->assertDatabaseMissing('denda', [
            'penyewaan_id' => $sewa->id,
            'jenis_denda' => 'keterlambatan',
        ]);
    }
}
