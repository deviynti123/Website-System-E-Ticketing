<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RemediationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamAssignmentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketFileController;
use App\Http\Controllers\TicketImportController;
use App\Http\Controllers\TicketListController;
use App\Http\Controllers\VulnerabilityAnalysisController;
use Illuminate\Support\Facades\Route;

// Hanya untuk yang BELUM login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Semua halaman lain wajib login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/download-report', [DashboardController::class, 'downloadReport'])->name('dashboard.report');

    // Pengajuan tiket + NDA (multi-step form & review)
    Route::get('/pengajuan-tiket', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets/review', [TicketController::class, 'review'])->name('tickets.review');
    Route::get('/tickets/review', [TicketController::class, 'confirmView'])->name('tickets.confirm-view');
    Route::post('/tickets/finalize', [TicketController::class, 'finalize'])->name('tickets.finalize');
    Route::get('/tickets/template-nda', [TicketController::class, 'downloadTemplate'])->name('tickets.template-nda');

    // Analisis kerentanan (OWASP Top 10)
    Route::get('/analisis-kerentanan/{ticket?}', [VulnerabilityAnalysisController::class, 'show'])->name('analysis.show');
    Route::put('/analisis-kerentanan/{ticket}', [VulnerabilityAnalysisController::class, 'update'])->name('analysis.update');

    // Perbaikan kerentanan + hasil verifikasi
    Route::get('/perbaikan-kerentanan/{ticket?}', [RemediationController::class, 'show'])->name('remediation.show');
    Route::post('/perbaikan-kerentanan/{ticket}', [RemediationController::class, 'store'])->name('remediation.store');
    Route::get('/hasil-verifikasi/{ticket?}', [RemediationController::class, 'result'])->name('remediation.result');
    Route::put('/hasil-verifikasi/{ticket}', [RemediationController::class, 'verify'])->name('remediation.verify');
    Route::post('/hasil-verifikasi/{ticket}/buka-kembali', [RemediationController::class, 'reopen'])->name('remediation.reopen');

    // Buka / unduh berkas yang pernah diunggah (dokumen pengajuan dan laporan perbaikan)
    Route::get('/tiket/{ticket}/dokumen/{document}', [TicketFileController::class, 'document'])->whereNumber('document')->name('files.document');
    Route::get('/tiket/{ticket}/laporan-perbaikan/{report}', [TicketFileController::class, 'report'])->whereNumber('report')->name('files.report');

    // Data instansi + import dari Excel/CSV (tim piket, ketua piket, admin)
    Route::middleware(fn ($request, $next) => abort_unless($request->user()->canManageInstitutions(), 403, 'Menu ini tidak tersedia untuk role Anda.') ?? $next($request))->group(function () {
        Route::get('/data-instansi', [InstitutionController::class, 'index'])->name('institutions.index');
        Route::get('/data-instansi/template', [InstitutionController::class, 'template'])->name('institutions.template');
        Route::post('/data-instansi/pratinjau', [InstitutionController::class, 'preview'])->name('institutions.preview');
        Route::post('/data-instansi/simpan', [InstitutionController::class, 'store'])->name('institutions.store');
        Route::delete('/data-instansi/pratinjau', [InstitutionController::class, 'cancel'])->name('institutions.cancel');
    });

    // Impor tiket dari Excel/CSV (hanya yang boleh mengajukan tiket)
    Route::middleware(fn ($request, $next) => abort_unless($request->user()->canSubmitTickets(), 403, 'Menu ini tidak tersedia untuk role Anda.') ?? $next($request))->group(function () {
        Route::get('/impor-tiket', [TicketImportController::class, 'index'])->name('ticket-import.index');
        Route::get('/impor-tiket/template', [TicketImportController::class, 'template'])->name('ticket-import.template');
        Route::post('/impor-tiket/pratinjau', [TicketImportController::class, 'preview'])->name('ticket-import.preview');
        Route::post('/impor-tiket/simpan', [TicketImportController::class, 'store'])->name('ticket-import.store');
        Route::delete('/impor-tiket/pratinjau', [TicketImportController::class, 'cancel'])->name('ticket-import.cancel');
    });

    // Penugasan tim oleh ketua piket
    Route::get('/penugasan-tim/{ticket}', [TeamAssignmentController::class, 'show'])->name('team-assignment.show');
    Route::put('/penugasan-tim/{ticket}', [TeamAssignmentController::class, 'update'])->name('team-assignment.update');

    // Notifikasi
    Route::get('/notifikasi/{notification}/buka', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi/tandai-dibaca', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Pengaturan sistem
    Route::get('/pengaturan', [SettingsController::class, 'show'])->name('settings');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    Route::get('/uji-penetrasi/tiket', [TicketListController::class, 'index'])
        ->defaults('service', 'pentest')->name('list.pentest');
    Route::get('/tanggap-insiden/tiket', [TicketListController::class, 'index'])
        ->defaults('service', 'incident')->name('list.incident');

    Route::post('/analisis-kerentanan/{ticket}/tugaskan', [VulnerabilityAnalysisController::class, 'assign'])->name('analysis.assign');
});
