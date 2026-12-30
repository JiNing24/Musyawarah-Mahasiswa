<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Membaca daftar NIM dari .xlsx/.csv dan menulis .xlsx sederhana, tanpa paket tambahan.
 * NIM pemilih = tepat 10 digit, diambil dari sel mana pun, jadi susunan kolom file bebas.
 */
class Lembar
{
    /** Batas isi satu bagian file .xlsx setelah diekstrak (melindungi dari "zip bomb"). */
    private const MAKS_BAGIAN = 20 * 1024 * 1024;

    public static function bisaXlsx(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** @return list<string> */
    public static function nimDariFile(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
            return self::nimDariTeks(implode("\n", self::selDariXlsx($file->getRealPath())));
        }

        return self::nimDariTeks((string) file_get_contents($file->getRealPath()));
    }

    /** @return list<string> NIM unik, urut kemunculan. */
    public static function nimDariTeks(string $isi): array
    {
        // Excel kadang menyimpan NIM sebagai angka ilmiah: 2.505551057E+9 atau 2,505551057E+09.
        $isi = preg_replace_callback('/(?<![\d.,])(\d)[.,](\d+)E\+?(\d+)/i', function ($m) {
            $pangkat = (int) $m[3];
            if (strlen($m[2]) > $pangkat) {
                return $m[0];
            }

            return $m[1].$m[2].str_repeat('0', $pangkat - strlen($m[2]));
        }, $isi);

        preg_match_all('/(?<!\d)\d{10}(?!\d)/', $isi, $cocok);

        return array_values(array_unique($cocok[0]));
    }

    /**
     * Semua isi sel teks/angka dari setiap lembar .xlsx.
     *
     * @return list<string>
     */
    public static function selDariXlsx(string $jalur): array
    {
        if (! self::bisaXlsx()) {
            throw new RuntimeException('File .xlsx tidak bisa dibaca di server ini. Simpan sebagai CSV lalu unggah lagi.');
        }
        $zip = new ZipArchive();
        if ($zip->open($jalur) !== true) {
            throw new RuntimeException('File Excel tidak bisa dibaca. Pastikan formatnya .xlsx, atau simpan sebagai CSV.');
        }

        try {
            $bersama = [];
            $sst = self::bagian($zip, 'xl/sharedStrings.xml');
            if ($sst !== null) {
                foreach (self::xml($sst)->xpath('//*[local-name()="si"]') as $si) {
                    $bersama[] = implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
                }
            }

            $sel = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nama = $zip->getNameIndex($i);
                if (! preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nama)) {
                    continue;
                }
                foreach (self::xml(self::bagian($zip, $nama))->xpath('//*[local-name()="c"]') as $c) {
                    $jenis = (string) $c['t'];
                    if ($jenis === 'inlineStr') {
                        $sel[] = implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]')));
                    } else {
                        $v = $c->xpath('./*[local-name()="v"]');
                        $nilai = $v ? (string) $v[0] : '';
                        $sel[] = $jenis === 's' ? ($bersama[(int) $nilai] ?? '') : $nilai;
                    }
                }
            }

            return $sel;
        } finally {
            $zip->close();
        }
    }

    /**
     * .xlsx satu lembar; semua sel disimpan sebagai teks (NIM tidak berubah jadi angka ilmiah).
     *
     * @param  list<list<string|int|null>>  $baris
     * @param  list<int>  $tebal  indeks baris (mulai 0) yang dicetak tebal
     * @param  list<int>|null  $lebar  lebar tiap kolom (satuan karakter); null = susunan daftar pemilih
     */
    public static function xlsx(array $baris, array $tebal = [0], ?array $lebar = null, string $namaLembar = 'Pemilih'): string
    {
        if (! self::bisaXlsx()) {
            throw new RuntimeException('Ekstensi zip PHP tidak tersedia.');
        }

        $data = '';
        foreach (array_values($baris) as $r => $kolom) {
            $data .= '<row r="'.($r + 1).'">';
            foreach (array_values($kolom) as $c => $nilai) {
                $gaya = in_array($r, $tebal, true) ? ' s="1"' : '';
                $data .= '<c r="'.self::kolom($c).($r + 1).'" t="inlineStr"'.$gaya.'><is><t xml:space="preserve">'
                    .htmlspecialchars((string) $nilai, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $data .= '</row>';
        }

        $lebar ??= [6, 14, 36, 30, 18, 18, 18];
        $kolom = '<cols>';
        foreach ($lebar as $i => $w) {
            $kolom .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.(int) $w.'" customWidth="1"/>';
        }
        $kolom .= '</cols>';

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $bagian = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.htmlspecialchars($namaLembar, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="'.$ns.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf fontId="0"/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="'.$ns.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'.$kolom.'<sheetData>'.$data.'</sheetData></worksheet>',
        ];

        $jalur = tempnam(sys_get_temp_dir(), 'musma');
        $zip = new ZipArchive();
        $zip->open($jalur, ZipArchive::OVERWRITE);
        foreach ($bagian as $nama => $isi) {
            $zip->addFromString($nama, $isi);
        }
        $zip->close();
        $hasil = (string) file_get_contents($jalur);
        @unlink($jalur);

        return $hasil;
    }

    /** CSV cadangan bila ekstensi zip tidak ada: titik koma (Excel berbahasa Indonesia) dan BOM agar huruf tetap benar. */
    public static function csv(array $baris): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($baris as $kolom) {
            fputcsv($out, array_map('strval', $kolom), ';', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    private static function kolom(int $i): string
    {
        $nama = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $nama = chr(65 + ($i - 1) % 26).$nama;
        }

        return $nama;
    }

    private static function bagian(ZipArchive $zip, string $nama): ?string
    {
        $info = $zip->statName($nama);
        if ($info === false) {
            return null;
        }
        if ($info['size'] > self::MAKS_BAGIAN) {
            throw new RuntimeException('File Excel terlalu besar untuk dibaca. Simpan hanya kolom NIM sebagai CSV.');
        }

        return (string) $zip->getFromName($nama);
    }

    private static function xml(?string $isi): \SimpleXMLElement
    {
        $xml = $isi === null ? false : simplexml_load_string($isi, \SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('File Excel tidak bisa dibaca. Pastikan formatnya .xlsx, atau simpan sebagai CSV.');
        }

        return $xml;
    }
}
