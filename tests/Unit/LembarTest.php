<?php

namespace Tests\Unit;

use App\Support\Lembar;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;
use Tests\Support\BuatXlsx;

class LembarTest extends TestCase
{
    use BuatXlsx;

    public function test_csv_kolom_bebas_koma_dan_titik_koma(): void
    {
        $isi = "No;Nama;NIM\n1;Andi;2505551001\n2;Budi;\"2505551002\"\nCatatan,2505551003,lain\n";
        $this->assertSame(['2505551001', '2505551002', '2505551003'], Lembar::nimDariTeks($isi));
    }

    public function test_nim_ganda_dihitung_sekali_dan_nim_bukan_10_digit_diabaikan(): void
    {
        $isi = "2505551001\n2505551001\n999999999\n25055510011\nNIM 2505551002\n";
        $this->assertSame(['2505551001', '2505551002'], Lembar::nimDariTeks($isi));
    }

    public function test_angka_ilmiah_dari_excel_dipulihkan(): void
    {
        $this->assertSame(['2505551057', '2023551005'], Lembar::nimDariTeks("2.505551057E+9;2,023551005E+09\n"));
    }

    public function test_bom_utf8_tidak_mengganggu(): void
    {
        $this->assertSame(['2505551001'], Lembar::nimDariTeks("\xEF\xBB\xBF2505551001\r\n"));
    }

    public function test_xlsx_teks_dan_angka_terbaca(): void
    {
        $jalur = $this->buatXlsx([['NIM', 'Nama'], ['2505551001', 'Andi'], [2505551002, 'Budi'], [2.505551003E9, 'Caca']]);
        $file = new UploadedFile($jalur, 'daftar.xlsx', null, null, true);

        $this->assertSame(['2505551001', '2505551002', '2505551003'], Lembar::nimDariFile($file));
    }

    public function test_xlsx_hasil_tulis_terbaca_balik(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($jalur, Lembar::xlsx([['NIM', 'Nama'], ['2505551001', 'Andi & <Budi>']]));
        $file = new UploadedFile($jalur, 'pemilih.xlsx', null, null, true);

        $this->assertSame(['2505551001'], Lembar::nimDariFile($file));
        $this->assertContains('Andi & <Budi>', Lembar::selDariXlsx($jalur));
    }
}
