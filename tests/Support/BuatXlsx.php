<?php

namespace Tests\Support;

use ZipArchive;

/** Membuat .xlsx minimal seperti keluaran Excel: teks lewat sharedStrings, NIM bisa berupa angka. */
trait BuatXlsx
{
    /** @param array<int, array<int, string|int|float>> $baris */
    protected function buatXlsx(array $baris): string
    {
        $teks = [];
        $sel = '';
        foreach ($baris as $r => $kolom) {
            $sel .= '<row r="'.($r + 1).'">';
            foreach ($kolom as $c => $nilai) {
                $ref = chr(65 + $c).($r + 1);
                if (is_string($nilai)) {
                    $teks[] = $nilai;
                    $sel .= '<c r="'.$ref.'" t="s"><v>'.(count($teks) - 1).'</v></c>';
                } else {
                    $sel .= '<c r="'.$ref.'"><v>'.$nilai.'</v></c>';
                }
            }
            $sel .= '</row>';
        }
        $sst = '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .implode('', array_map(fn ($t) => '<si><t>'.htmlspecialchars($t).'</t></si>', $teks)).'</sst>';
        $lembar = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sel.'</sheetData></worksheet>';

        $jalur = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($jalur, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('xl/sharedStrings.xml', $sst);
        $zip->addFromString('xl/worksheets/sheet1.xml', $lembar);
        $zip->close();

        return $jalur;
    }
}
