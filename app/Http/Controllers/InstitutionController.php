<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Services\InstitutionImporter;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

class InstitutionController extends Controller
{
    private const SESSION_KEY = 'institution_import';

    public function __construct(private InstitutionImporter $importer) {}

    public function index(Request $request): View
    {
        return view('institutions.index', [
            'institutions' => Institution::query()->withCount('tickets')->orderBy('name')->get(),
            'preview' => $request->session()->get(self::SESSION_KEY),
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih berkas Excel atau CSV dulu.',
            'file.mimes' => 'Format berkas harus .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $file = $request->file('file');

        try {
            $rows = SpreadsheetReader::read($file->getRealPath(), $file->getClientOriginalExtension());
            $preview = $this->importer->preview($rows);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $request->session()->put(self::SESSION_KEY, $preview + ['file_name' => $file->getClientOriginalName()]);

        return redirect()->route('institutions.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $preview = $request->session()->pull(self::SESSION_KEY);
        if (! $preview) {
            return redirect()->route('institutions.index')->withErrors(['file' => 'Tidak ada hasil pratinjau. Unggah berkas lagi.']);
        }

        $result = $this->importer->commit($preview['rows']);

        return redirect()->route('institutions.index')
            ->with('status', "Import selesai: {$result['created']} instansi baru, {$result['updated']} diperbarui.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('institutions.index');
    }

    public function template(): Response
    {
        $csv = "\xEF\xBB\xBF"."Nama Instansi,PIC,Email,No Telp\r\n"
            ."Dinas Komunikasi dan Informatika,Budi Santoso,budi@contoh.id,081234567890\r\n"
            ."RSUD Contoh,Siti Aminah,siti@contoh.id,082345678901\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-instansi.csv"',
        ]);
    }
}
