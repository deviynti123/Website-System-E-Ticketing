<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan CSIRT</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0; color: #0f172a; }
        h2 { font-size: 12px; margin: 22px 0 8px; color: #0f172a; }
        .muted { color: #64748b; }
        .head { border-bottom: 2px solid #2563eb; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .stats td { width: 25%; border: 1px solid #e2e8f0; padding: 10px; }
        .stats .num { font-size: 20px; font-weight: bold; margin-top: 4px; }
        .list th { background: #f1f5f9; text-align: left; font-size: 8.5px; text-transform: uppercase; color: #64748b; padding: 7px 6px; border-bottom: 1px solid #e2e8f0; }
        .list td { padding: 7px 6px; border-bottom: 1px solid #eef2f7; vertical-align: middle; }
        .bar-bg { background: #f1f5f9; height: 6px; }
        .bar { height: 6px; }
        .pill { padding: 2px 7px; border-radius: 8px; font-size: 8.5px; }
        .open { background: #d1fae5; color: #047857; }
        .ongoing { background: #fef3c7; color: #b45309; }
        .closed { background: #fee2e2; color: #b91c1c; }
        .foot { margin-top: 24px; font-size: 8px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
@php
    $tickets  = $tickets ?? [];
    $stats    = $stats ?? [
        'total'   => count($tickets),
        'open'    => collect($tickets)->where('status', 'open')->count(),
        'ongoing' => collect($tickets)->where('status', 'ongoing')->count(),
        'closed'  => collect($tickets)->where('status', 'closed')->count(),
    ];
    $owasp    = collect($owasp ?? [])->map(fn ($r) => array_values((array) $r))->filter(fn ($r) => count($r) >= 2)->values()->all();
    $maxOwasp = $owasp ? (max(array_column($owasp, 1)) ?: 1) : 1;
    $sla      = $sla ?? 0;
    $incident = $incident ?? ['ransomware' => 0, 'defacement' => 0];
    $colors   = ['#f43f5e', '#f59e0b', '#6366f1', '#3b82f6', '#60a5fa', '#38bdf8', '#f87171', '#94a3b8'];
    $label    = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'];
@endphp

<div class="head">
    <h1>Laporan Operasi Keamanan Siber</h1>
    <div class="muted">CSIRT Government Cyber Security &nbsp;•&nbsp; Dibuat {{ $generatedAt->format('d/m/Y H:i') }}</div>
</div>

<h2>Ringkasan Tiket</h2>
<table class="stats">
    <tr>
        <td><span class="muted">Total Tiket Masuk</span><div class="num">{{ $stats['total'] }}</div></td>
        <td><span class="muted">Open</span><div class="num">{{ $stats['open'] }}</div></td>
        <td><span class="muted">On Going</span><div class="num">{{ $stats['ongoing'] }}</div></td>
        <td><span class="muted">Closed</span><div class="num">{{ $stats['closed'] }}</div></td>
    </tr>
</table>

<h2>Distribusi Kategori OWASP Top 10</h2>
@if ($owasp)
    <table class="list">
        @foreach ($owasp as $i => $row)
            <tr>
                <td style="width: 38%;">{{ $row[0] }}</td>
                <td style="width: 47%;">
                    <div class="bar-bg"><div class="bar" style="width: {{ round($row[1] / $maxOwasp * 100) }}%; background: {{ $colors[$i % count($colors)] }};"></div></div>
                </td>
                <td style="width: 15%; text-align: right;"><b>{{ $row[1] }}</b> temuan</td>
            </tr>
        @endforeach
    </table>
@else
    <p class="muted">Belum ada data temuan.</p>
@endif

<h2>Status Tanggap Insiden</h2>
<table class="stats">
    <tr>
        <td><span class="muted">Terselesaikan (SLA)</span><div class="num">{{ $sla }}%</div></td>
        <td><span class="muted">Ransomware</span><div class="num">{{ $incident['ransomware'] }}</div></td>
        <td><span class="muted">Defacement</span><div class="num">{{ $incident['defacement'] }}</div></td>
        <td></td>
    </tr>
</table>

<h2>Daftar Tiket Pengajuan</h2>
<table class="list">
    <thead>
        <tr>
            <th>ID Tiket</th>
            <th>Instansi / Target Aset</th>
            <th>Layanan</th>
            <th>Analis PIC</th>
            <th>Update</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($tickets as $t)
            @php
                $st = $t['status'] ?? 'closed';
                $svc = str_contains(strtolower($t['service'] ?? ''), 'pen') ? 'Uji Penetrasi' : 'Tanggap Insiden';
            @endphp
            <tr>
                <td><b>{{ $t['id'] ?? '' }}</b></td>
                <td>{{ $t['institution'] ?? '' }}<br><span class="muted">{{ $t['target'] ?? '' }}</span></td>
                <td>{{ $svc }}</td>
                <td>{{ $t['analyst'] ?? '-' }}</td>
                <td class="muted">{{ $t['updated'] ?? '' }}</td>
                <td><span class="pill {{ $st }}">{{ $label[$st] ?? $st }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted" style="text-align: center; padding: 16px;">Belum ada tiket.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="foot">Dokumen ini dibuat otomatis oleh Sistem E-Ticketing CSIRT.</div>
</body>
</html>