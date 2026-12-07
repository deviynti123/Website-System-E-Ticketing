<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use App\Services\InstitutionImporter;
use App\Support\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

class InstitutionImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat berkas .xlsx minimal (teks lewat sharedStrings) dari daftar baris.
     *
     * @param  list<list<string>>  $rows
     */
    private function makeXlsx(array $rows): string
    {
        $strings = [];
        $sheetRows = '';
        foreach ($rows as $r => $cells) {
            $sheetRows .= '<row r="'.($r + 1).'">';
            foreach ($cells as $c => $value) {
                $strings[] = $value;
                $sheetRows .= '<c r="'.chr(65 + $c).($r + 1).'" t="s"><v>'.(count($strings) - 1).'</v></c>';
            }
            $sheetRows .= '</row>';
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml" Type="x"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }

    #[Test]
    public function xlsx_dibaca_menjadi_baris(): void
    {
        $path = $this->makeXlsx([['Nama Instansi', 'PIC'], ['Dinas A', 'Budi']]);

        $this->assertSame([['Nama Instansi', 'PIC'], ['Dinas A', 'Budi']], SpreadsheetReader::read($path, 'xlsx'));
    }

    #[Test]
    public function berkas_xlsx_rusak_ditolak(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($path, 'bukan zip');

        $this->expectException(InvalidArgumentException::class);
        SpreadsheetReader::read($path, 'xlsx');
    }

    #[Test]
    public function nama_yang_sama_dikenali_sebagai_satu_instansi(): void
    {
        Institution::factory()->create(['name' => 'Dinas Kominfo', 'name_key' => 'dinas kominfo', 'pic_name' => 'Lama']);

        $preview = (new InstitutionImporter)->preview([
            ['Nama Instansi', 'PIC', 'Email'],
            ['DINAS  KOMINFO.', 'Baru', ''],
            ['RSUD Satu', 'Siti', 'siti@a.id'],
            ['rsud satu', 'Siti', 'siti@a.id'],
            ['', 'Tanpa nama', ''],
            ['Dinas Lain', 'X', 'bukan-email'],
        ]);

        $this->assertSame(['update', 'new', 'duplicate', 'error', 'error'], array_column($preview['rows'], 'status'));

        $result = (new InstitutionImporter)->commit($preview['rows']);

        $this->assertSame(['created' => 1, 'updated' => 1], $result);
        $this->assertSame(2, Institution::count());
        $this->assertSame('Baru', Institution::where('name_key', 'dinas kominfo')->value('pic_name'));
    }

    #[Test]
    public function kolom_nama_instansi_wajib_ada(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InstitutionImporter)->preview([['Foo', 'Bar'], ['a', 'b']]);
    }

    #[Test]
    public function alur_unggah_pratinjau_lalu_simpan(): void
    {
        $user = User::factory()->create();
        $file = new UploadedFile(
            $this->makeXlsx([['Nama Instansi', 'Email'], ['Dinas Baru', 'a@b.id']]),
            'instansi.xlsx',
            null,
            null,
            true,
        );

        $this->actingAs($user)->post(route('institutions.preview'), ['file' => $file])
            ->assertRedirect(route('institutions.index'));

        $this->assertSame(0, Institution::count());

        $this->actingAs($user)->post(route('institutions.store'))
            ->assertRedirect(route('institutions.index'));

        $this->assertSame('Dinas Baru', Institution::first()->name);
    }

    #[Test]
    public function halaman_dan_template_hanya_untuk_yang_login(): void
    {
        $this->get(route('institutions.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('institutions.template'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="template-instansi.csv"');
    }
}
