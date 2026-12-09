<?php

namespace Tests\Unit;

use App\Support\SimpleXlsx;
use Tests\TestCase;
use ZipArchive;

class SimpleXlsxTest extends TestCase
{
    public function test_it_generates_valid_xlsx_archive_with_escaped_xml(): void
    {
        $response = (new SimpleXlsx())
            ->addSheet('Data: Inventaris / 2026', [
                ['Judul & <Laporan>'],
                ['No', 'Nama', 'Jumlah'],
                [1, 'Kabel & Adapter <HDMI>', 5],
            ], headerRow: 1, widths: [5, 30, 10], titleRows: [0])
            ->download('test-export.xlsx');

        $path = $response->getFile()->getPathname();

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);

        $workbook = $zip->getFromName('xl/workbook.xml');
        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        @unlink($path);

        $this->assertStringContainsString('Data  Inventaris   2026', $workbook);
        $this->assertStringContainsString('Kabel &amp; Adapter &lt;HDMI&gt;', $sheet1);
        $this->assertStringContainsString('<v>5</v>', $sheet1);
    }
}
