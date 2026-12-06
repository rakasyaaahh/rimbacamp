<?php

namespace Tests\Feature;

use App\Models\AlatCamping;
use App\Models\DetailPenyewaan;
use App\Models\KategoriAlat;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanPdfAdminTest extends TestCase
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

    public function test_non_admin_ditolak_mengakses_laporan_pdf(): void
    {
        $pelanggan = $this->buatPengguna('pelanggan');
        $petugas = $this->buatPengguna('petugas');

        $this->get(route('admin.laporan.pdf'))->assertRedirect(route('login'));
        $this->actingAs($pelanggan)->get(route('admin.laporan.pdf'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.pdf'))->assertForbidden();
    }

    public function test_admin_dapat_mencetak_dan_mengunduh_laporan_pdf_dengan_filter(): void
    {
        $admin = $this->buatPengguna('admin');
        $pelanggan = $this->buatPengguna('pelanggan');

        $kategori = KategoriAlat::create([
            'nama_kategori' => 'Tenda',
            'slug' => 'tenda',
        ]);

        $alat = AlatCamping::create([
            'kategori_id' => $kategori->id,
            'nama_alat' => 'Tenda Dome 4P',
            'slug' => 'tenda-dome-4p',
            'deskripsi' => 'Tenda kapasitas 4 orang tahan hujan.',
            'kelengkapan_standar' => 'Inner, Flysheet, Frame, Pasak',
            'harga_per_hari' => 50000,
            'stok_total' => 5,
        ]);

        $sewa = Penyewaan::create([
            'kode_booking' => 'RC-PDF-001',
            'user_id' => $pelanggan->id,
            'tanggal_sewa' => '2026-12-01',
            'tanggal_kembali' => '2026-12-03',
            'tipe_pembayaran' => 'lunas',
            'payment_type' => 'full',
            'payment_status' => 'paid',
            'total_harga' => 100000,
            'jumlah_dibayar' => 100000,
            'status_sewa' => 'selesai',
            'is_offline' => false,
            'status_jaminan_ktp' => 'dikembalikan',
        ]);

        DetailPenyewaan::create([
            'penyewaan_id' => $sewa->id,
            'alat_id' => $alat->id,
            'jumlah' => 1,
            'harga_satuan' => 50000,
            'subtotal' => 100000,
        ]);

        // Stream inline PDF dengan filter aktif
        $responsStream = $this->actingAs($admin)->get(route('admin.laporan.pdf', [
            'tanggal_mulai' => '2026-12-01',
            'tanggal_akhir' => '2026-12-06',
            'status_sewa' => 'selesai',
        ]));

        $responsStream->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $responsStream->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $responsStream->getContent());

        // Download PDF langsung (?download=1) dan periode kosong
        $responsDownload = $this->actingAs($admin)->get(route('admin.laporan.pdf', [
            'tanggal_mulai' => '2025-01-01',
            'tanggal_akhir' => '2025-01-02',
            'download' => 1,
        ]));

        $responsDownload->assertOk();
        $this->assertStringContainsString('attachment', (string) $responsDownload->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $responsDownload->getContent());
    }
}
