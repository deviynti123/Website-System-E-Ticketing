<?php

/*
 * Subkategori (jenis temuan) per kategori insiden pada layanan Tanggap Insiden.
 * Daftar awal yang umum ditemui: sesuaikan dengan prosedur dan klasifikasi CSIRT sebelum dipakai resmi.
 * Kolom "Lainnya" selalu tersedia di tampilan.
 */
return [
    'RW' => [
        'RW-ENCRYPT'  => 'File terenkripsi (ekstensi berubah)',
        'RW-NOTE'     => 'Catatan tebusan (ransom note) ditemukan',
        'RW-LATERAL'  => 'Penyebaran ke host lain (lateral movement)',
        'RW-BACKUP'   => 'Backup terhapus atau ikut terenkripsi',
        'RW-EXFIL'    => 'Data dicuri sebelum dienkripsi (double extortion)',
        'RW-RDP'      => 'Akses awal lewat RDP atau VPN terbuka / kredensial bocor',
        'RW-PHISHING' => 'Akses awal lewat phishing atau lampiran berbahaya',
        'RW-VULN'     => 'Akses awal lewat kerentanan yang belum ditambal',
        'RW-PERSIST'  => 'Akun atau akses backdoor (persistence) ditemukan',
    ],
    'DF' => [
        'DF-HOME'     => 'Halaman utama diubah',
        'DF-PAGES'    => 'Beberapa halaman atau subdomain diubah',
        'DF-SPAM'     => 'Konten judi online atau spam disisipkan',
        'DF-WEBSHELL' => 'Web shell terpasang',
        'DF-CMS'      => 'Celah pada CMS atau plugin usang',
        'DF-UPLOAD'   => 'Celah unggah file',
        'DF-SQLI'     => 'SQL injection',
        'DF-CRED'     => 'Kredensial admin lemah atau bocor',
        'DF-DB'       => 'Isi database diubah',
    ],
];
