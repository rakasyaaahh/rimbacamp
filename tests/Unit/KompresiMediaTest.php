<?php

namespace Tests\Unit;

use App\Support\MediaHelper;
use PHPUnit\Framework\TestCase;

class KompresiMediaTest extends TestCase
{
    public function test_kompres_biner_mengecilkan_gambar_besar_dan_mengabaikan_yang_kecil(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi gd tidak tersedia.');
        }

        // Input non-gambar & di bawah batas harus dikembalikan apa adanya
        $this->assertSame('abc', MediaHelper::kompresBiner('abc', 600_000));
        $this->assertSame('', MediaHelper::kompresBiner('', 600_000));

        $im = imagecreatetruecolor(2400, 1800);
        for ($y = 0; $y < 1800; $y += 3) {
            imagefilledrectangle($im, 0, $y, 2400, $y + 2, ($y * 7919) % 16777215);
        }
        ob_start();
        imagejpeg($im, null, 100);
        $biner = (string) ob_get_clean();
        imagedestroy($im);

        $hasil = MediaHelper::kompresBiner($biner, 600_000);

        $this->assertLessThan(strlen($biner), strlen($hasil));
        $this->assertLessThanOrEqual(600_000, strlen($hasil));
        $this->assertStringStartsWith("\xFF\xD8\xFF", $hasil);
    }
}
