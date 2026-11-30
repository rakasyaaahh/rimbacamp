<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $pathQris = $this->siapkanGambarQrisContoh();

        $metodeDefault = [
            [
                'name' => 'QRIS RimbaCamp',
                'type' => 'qris',
                'account_number' => null,
                'account_name' => 'RimbaCamp Outdoor',
                'qris_image' => $pathQris,
                'instructions' => 'Scan kode QRIS melalui aplikasi mobile banking atau e-wallet (GoPay, OVO, DANA, ShopeePay, LinkAja), lalu unggah bukti transaksi berhasil.',
                'is_active' => true,
            ],
            [
                'name' => 'Transfer Bank BCA',
                'type' => 'bank_transfer',
                'account_number' => '1234567890',
                'account_name' => 'RimbaCamp Outdoor',
                'qris_image' => null,
                'instructions' => 'Transfer sesuai nominal tagihan ke rekening BCA di atas, kemudian unggah foto atau tangkapan layar bukti transfer.',
                'is_active' => true,
            ],
            [
                'name' => 'E-Wallet GoPay / DANA',
                'type' => 'ewallet',
                'account_number' => '081234567890',
                'account_name' => 'RimbaCamp Outdoor',
                'qris_image' => null,
                'instructions' => 'Kirim saldo sesuai nominal tagihan ke nomor GoPay atau DANA di atas, lalu unggah bukti pembayaran.',
                'is_active' => true,
            ],
            [
                'name' => 'Tunai di Toko',
                'type' => 'cash',
                'account_number' => null,
                'account_name' => 'Kasir RimbaCamp',
                'qris_image' => null,
                'instructions' => 'Pembayaran tunai langsung di kasir toko RimbaCamp saat transaksi walk-in atau pelunasan di tempat.',
                'is_active' => true,
            ],
        ];

        foreach ($metodeDefault as $item) {
            $ada = PaymentMethod::where('name', $item['name'])
                ->where('type', $item['type'])
                ->first();

            if ($ada) {
                if ($ada->type === 'qris' && empty($ada->qris_image) && $pathQris) {
                    $ada->update(['qris_image' => $pathQris]);
                }

                continue;
            }

            PaymentMethod::create($item);
        }
    }

    // Buat gambar QRIS contoh agar tampilan checkout langsung berfungsi sebelum admin mengunggah QRIS asli
    private function siapkanGambarQrisContoh(): ?string
    {
        $path = 'qris/qris-rimbacamp-default.png';
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        if (! extension_loaded('gd')) {
            return null;
        }

        $ukuran = 360;
        $img = imagecreatetruecolor($ukuran, $ukuran);
        $putih = imagecolorallocate($img, 255, 255, 255);
        $gelap = imagecolorallocate($img, 24, 24, 27);
        $hijau = imagecolorallocate($img, 20, 83, 45);
        imagefill($img, 0, 0, $putih);

        $grid = 21;
        $margin = 36;
        $sel = (int) floor(($ukuran - ($margin * 2)) / $grid);

        $gambarFinder = function (int $gx, int $gy) use ($img, $margin, $sel, $gelap, $putih, $hijau) {
            $x = $margin + $gx * $sel;
            $y = $margin + $gy * $sel;
            imagefilledrectangle($img, $x, $y, $x + 7 * $sel - 1, $y + 7 * $sel - 1, $gelap);
            imagefilledrectangle($img, $x + $sel, $y + $sel, $x + 6 * $sel - 1, $y + 6 * $sel - 1, $putih);
            imagefilledrectangle($img, $x + 2 * $sel, $y + 2 * $sel, $x + 5 * $sel - 1, $y + 5 * $sel - 1, $hijau);
        };

        $gambarFinder(0, 0);
        $gambarFinder(14, 0);
        $gambarFinder(0, 14);

        mt_srand(20261130);
        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                $diFinder = ($r < 8 && $c < 8) || ($r < 8 && $c > 12) || ($r > 12 && $c < 8);
                if ($diFinder) {
                    continue;
                }
                if (mt_rand(0, 100) < 48) {
                    $x = $margin + $c * $sel;
                    $y = $margin + $r * $sel;
                    imagefilledrectangle($img, $x, $y, $x + $sel - 1, $y + $sel - 1, $gelap);
                }
            }
        }

        imagestring($img, 3, 128, 12, 'QRIS RIMBACAMP', $hijau);
        imagestring($img, 2, 106, $ukuran - 22, 'NMID: ID102030405060', $gelap);

        ob_start();
        imagepng($img);
        $konten = ob_get_clean();
        imagedestroy($img);

        if ($konten !== false) {
            Storage::disk('public')->put($path, $konten);

            return $path;
        }

        return null;
    }
}
