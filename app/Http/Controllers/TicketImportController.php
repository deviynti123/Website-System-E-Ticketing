<?php

namespace App\Http\Controllers;

use App\Services\TicketImporter;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use InvalidArgumentException;

class TicketImportController extends Controller
{
    private const SESSION_KEY = 'ticket_import';

    public function __construct(private TicketImporter $importer) {}

    public function index(Request $request): View
    {
        return view('tickets.import', ['preview' => $request->session()->get(self::SESSION_KEY)]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih berkas Excel atau CSV dulu.',
            'file.mimes' => 'Format berkas harus .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa upload_max_filesize di php.ini.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('ticket-import.index')->withErrors($validator);
        }

        $file = $request->file('file');

        try {
            $rows = SpreadsheetReader::read($file->getRealPath(), $file->getClientOriginalExtension());
            $preview = $this->importer->preview($rows);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('ticket-import.index')->withErrors(['file' => $e->getMessage()]);
        }

        $request->session()->put(self::SESSION_KEY, $preview + ['file_name' => $file->getClientOriginalName()]);

        return redirect()->route('ticket-import.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $preview = $request->session()->pull(self::SESSION_KEY);
        if (! $preview) {
            return redirect()->route('ticket-import.index')->withErrors(['file' => 'Tidak ada hasil pratinjau. Unggah berkas lagi.']);
        }

        $result = $this->importer->commit($preview['tickets'], $request->user());

        $message = "Import selesai: {$result['created']} tiket dibuat.";
        if ($result['failed'] > 0) {
            $message .= " {$result['failed']} tiket gagal disimpan.";
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('ticket-import.index');
    }

    public function template(): Response
    {
        $csv = "\xEF\xBB\xBF"."Kode,Nama Instansi,Jenis Layanan,Kategori,Temuan,PIC,Email,No Telp,Tim,Tanggal Mulai,Tanggal Selesai\r\n"
            ."1,Dinas Komunikasi dan Informatika,Uji Penetrasi,A01,Akses halaman admin tanpa login,Budi Santoso,budi@contoh.id,081234567890,Tim Alfa,01/12/2026,15/12/2026\r\n"
            ."1,Dinas Komunikasi dan Informatika,Uji Penetrasi,A03,SQL injection pada form pencarian,,,,,,\r\n"
            ."2,RSUD Contoh,Tanggap Insiden,RW,Berkas terenkripsi di server arsip,Siti Aminah,siti@contoh.id,082345678901,Tim Beta,05/12/2026,10/12/2026\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-tiket.csv"',
        ]);
    }
}
