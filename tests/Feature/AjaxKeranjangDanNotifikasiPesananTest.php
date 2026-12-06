<?php

namespace Tests\Feature;

use App\Models\AlatCamping;
use App\Models\KategoriAlat;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AjaxKeranjangDanNotifikasiPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $petugas;

    private User $pelanggan;

    private AlatCamping $alatTenda;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama_lengkap' => 'Admin RimbaCamp',
            'email' => 'admin@gmail.com',
            'no_hp' => '081200000001',
            'password' => Hash::make('password'),
            'peran' => 'admin',
        ]);

        $this->petugas = User::create([
            'nama_lengkap' => 'Petugas Toko',
            'email' => 'petugas@gmail.com',
            'no_hp' => '081200000002',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
        ]);

        $this->pelanggan = User::create([
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'pelanggan@gmail.com',
            'no_hp' => '081200000003',
            'password' => Hash::make('password'),
            'peran' => 'pelanggan',
        ]);

        $kategori = KategoriAlat::create([
            'nama_kategori' => 'Tenda & Shelter',
            'slug' => 'tenda-shelter',
        ]);

        $this->alatTenda = AlatCamping::create([
            'kategori_id' => $kategori->id,
            'nama_alat' => 'Tenda Dome 4P',
            'deskripsi' => 'Tenda kapasitas 4 orang.',
            'kelengkapan_standar' => '1x Tenda, 1x Flysheet',
            'harga_per_hari' => 50000,
            'stok_total' => 2,
        ]);

        $this->seed(PaymentMethodSeeder::class);
    }

    public function test_ajax_tambah_keranjang_mengembalikan_json_dan_validasi_stok_422(): void
    {
        $besok = now()->addDay()->toDateString();
        $lusa = now()->addDays(2)->toDateString();

        $res1 = $this->actingAs($this->pelanggan)
            ->postJson(route('keranjang.tambah', $this->alatTenda), [
                'tanggal_sewa' => $besok,
                'tanggal_kembali' => $lusa,
                'jumlah' => 1,
            ]);

        $res1->assertOk()
            ->assertJson([
                'success' => true,
                'cart_count' => 1,
            ]);

        $res2 = $this->actingAs($this->pelanggan)
            ->postJson(route('keranjang.tambah', $this->alatTenda), [
                'tanggal_sewa' => $besok,
                'tanggal_kembali' => $lusa,
                'jumlah' => 1,
            ]);

        $res2->assertOk()
            ->assertJson([
                'success' => true,
                'cart_count' => 2,
            ]);

        // Stok maksimal 2 -> tambah 1 lagi harus gagal 422 JSON
        $resGagal = $this->actingAs($this->pelanggan)
            ->postJson(route('keranjang.tambah', $this->alatTenda), [
                'tanggal_sewa' => $besok,
                'tanggal_kembali' => $lusa,
                'jumlah' => 1,
            ]);

        $resGagal->assertStatus(422)
            ->assertJson([
                'success' => false,
                'cart_count' => 2,
            ]);
    }

    public function test_notifikasi_pesanan_hanya_dapat_diakses_admin_dan_petugas(): void
    {
        $metode = PaymentMethod::firstOrFail();

        $pesananBaru = Penyewaan::create([
            'kode_booking' => 'CMP-20261206-NEW01',
            'user_id' => $this->pelanggan->id,
            'payment_method_id' => $metode->id,
            'tanggal_sewa' => now()->addDay()->toDateString(),
            'tanggal_kembali' => now()->addDays(2)->toDateString(),
            'tipe_pembayaran' => 'lunas',
            'payment_type' => 'lunas',
            'payment_status' => 'paid',
            'total_harga' => 100000,
            'jumlah_dibayar' => 100000,
            'dp_amount' => 0,
            'remaining_amount' => 0,
            'status_sewa' => 'menunggu_acc',
            'status_jaminan_ktp' => 'belum_diserahkan',
        ]);

        // Tamu tidak terautentikasi ditolak 401 untuk JSON
        $this->getJson(route('petugas.notifikasi-pesanan'))
            ->assertStatus(401);

        // Pelanggan wajib ditolak 403 Forbidden
        $this->actingAs($this->pelanggan)
            ->getJson(route('petugas.notifikasi-pesanan'))
            ->assertForbidden();

        // Petugas menerima count dan item terbaru
        $this->actingAs($this->petugas)
            ->getJson(route('petugas.notifikasi-pesanan'))
            ->assertOk()
            ->assertJson([
                'count' => 1,
            ])
            ->assertJsonPath('items.0.kode_booking', $pesananBaru->kode_booking)
            ->assertJsonPath('items.0.nama_penyewa', 'Budi Santoso');

        // Admin menerima data yang sama
        $this->actingAs($this->admin)
            ->getJson(route('petugas.notifikasi-pesanan'))
            ->assertOk()
            ->assertJson([
                'count' => 1,
            ]);

        // Layout pelanggan tidak menampilkan lonceng notifikasi staf
        $this->actingAs($this->pelanggan)
            ->get(route('pelanggan.sewa-saya'))
            ->assertOk()
            ->assertDontSee('data-order-notif-root');

        // Layout petugas menampilkan lonceng notifikasi dan kode booking awal dari View Composer
        $this->actingAs($this->petugas)
            ->get(route('petugas.antrean'))
            ->assertOk()
            ->assertSee('data-order-notif-root')
            ->assertSee($pesananBaru->kode_booking);
    }

    public function test_media_controller_idor_403_id_tidak_valid_404_dan_etag_304(): void
    {
        $pelangganLain = User::create([
            'nama_lengkap' => 'Siti Aminah',
            'email' => 'siti@gmail.com',
            'no_hp' => '081200000099',
            'password' => Hash::make('password'),
            'peran' => 'pelanggan',
        ]);

        $metode = PaymentMethod::firstOrFail();
        // PNG 1x1 transparan valid dalam format Data URI
        $pngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $sewa = Penyewaan::create([
            'kode_booking' => 'CMP-20261206-MED01',
            'user_id' => $this->pelanggan->id,
            'payment_method_id' => $metode->id,
            'tanggal_sewa' => now()->addDay()->toDateString(),
            'tanggal_kembali' => now()->addDays(2)->toDateString(),
            'tipe_pembayaran' => 'lunas',
            'payment_type' => 'lunas',
            'payment_status' => 'paid',
            'total_harga' => 50000,
            'jumlah_dibayar' => 50000,
            'dp_amount' => 0,
            'remaining_amount' => 0,
            'bukti_bayar' => $pngBase64,
            'foto_ktp_jaminan' => $pngBase64,
            'status_sewa' => 'menunggu_acc',
            'status_jaminan_ktp' => 'belum_diserahkan',
        ]);

        $urlKtp = route('media.stream', ['model' => 'penyewaan', 'id' => $sewa->id, 'field' => 'foto_ktp_jaminan']);

        // Pelanggan lain diblokir 403 Forbidden (anti-IDOR)
        $this->actingAs($pelangganLain)->get($urlKtp)->assertForbidden();

        // ID non-numerik dikembalikan 404 (mencegah crash PostgreSQL 22P02)
        $this->actingAs($this->admin)
            ->get(route('media.stream', ['model' => 'penyewaan', 'id' => 'abc', 'field' => 'foto_ktp_jaminan']))
            ->assertNotFound();

        // Pemilik & Petugas boleh akses dan menerima ETag + Cache-Control private
        $res = $this->actingAs($this->petugas)->get($urlKtp);
        $res->assertOk()
            ->assertHeader('Cache-Control', 'max-age=3600, private');

        $etag = $res->headers->get('ETag');
        $this->assertNotEmpty($etag);

        // Conditional request dengan If-None-Match mengembalikan 304 Not Modified
        $this->actingAs($this->petugas)
            ->withHeaders(['If-None-Match' => $etag])
            ->get($urlKtp)
            ->assertStatus(304);
    }

    public function test_acc_pesanan_cek_ulang_stok_dan_validasi_edge_case(): void
    {
        $metode = PaymentMethod::firstOrFail();

        $sewa = Penyewaan::create([
            'kode_booking' => 'CMP-20261206-STK01',
            'user_id' => $this->pelanggan->id,
            'payment_method_id' => $metode->id,
            'tanggal_sewa' => now()->addDay()->toDateString(),
            'tanggal_kembali' => now()->addDays(2)->toDateString(),
            'tipe_pembayaran' => 'lunas',
            'payment_type' => 'lunas',
            'payment_status' => 'paid',
            'total_harga' => 100000,
            'jumlah_dibayar' => 100000,
            'dp_amount' => 0,
            'remaining_amount' => 0,
            'status_sewa' => 'menunggu_acc',
            'status_jaminan_ktp' => 'belum_diserahkan',
        ]);

        \App\Models\DetailPenyewaan::create([
            'penyewaan_id' => $sewa->id,
            'alat_id' => $this->alatTenda->id,
            'jumlah' => 2,
            'harga_satuan' => 50000,
            'subtotal' => 100000,
        ]);

        // Simulasikan stok fisik berkurang menjadi 1 unit sebelum ACC
        $this->alatTenda->update(['stok_total' => 1]);

        $this->actingAs($this->petugas)
            ->patch(route('petugas.verifikasi.setujui', $sewa))
            ->assertRedirect()
            ->assertSessionHas('galat');

        $this->assertEquals('menunggu_acc', $sewa->fresh()->status_sewa);

        // Query kategori_id non-numerik di beranda tetap 200 OK (aman di PostgreSQL)
        $this->get(route('beranda', ['kategori_id' => 'bukan-angka']))->assertOk();

        // Tanggal mundur di checkout langsung otomatis dinormalisasi ke hari ini (tidak 500)
        $this->alatTenda->update(['stok_total' => 2]);
        $this->actingAs($this->pelanggan)
            ->get(route('pelanggan.checkout', ['alatCamping' => $this->alatTenda, 'tanggal_sewa' => '2020-01-01', 'tanggal_kembali' => '2020-01-02']))
            ->assertOk();
    }
}
