<?php

// Subkategori per kategori OWASP Top 10 (2021). Daftar pendek yang umum ditemui + "Lainnya".
// Format: 'key' => ['name' => ..., 'cwe' => ...]. Cocokkan dengan owasp.org sebelum dipakai resmi.
return [
    'A01' => [
        'idor'           => ['name' => 'IDOR / akses objek milik user lain', 'cwe' => 'CWE-639'],
        'missing_authz'  => ['name' => 'Otorisasi tidak ada atau tidak lengkap', 'cwe' => 'CWE-862'],
        'priv_esc'       => ['name' => 'Eskalasi hak akses', 'cwe' => 'CWE-269'],
        'path_traversal' => ['name' => 'Path traversal', 'cwe' => 'CWE-22'],
        'csrf'           => ['name' => 'CSRF', 'cwe' => 'CWE-352'],
        'open_redirect'  => ['name' => 'Open redirect', 'cwe' => 'CWE-601'],
        'dir_listing'    => ['name' => 'Directory listing / forced browsing', 'cwe' => 'CWE-548'],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A02' => [
        'weak_algo'      => ['name' => 'Algoritma kriptografi lemah / usang', 'cwe' => 'CWE-327'],
        'cleartext_tx'   => ['name' => 'Data dikirim tanpa enkripsi (HTTP)', 'cwe' => 'CWE-319'],
        'cleartext_store'=> ['name' => 'Data sensitif disimpan tanpa enkripsi', 'cwe' => 'CWE-312'],
        'hardcoded_key'  => ['name' => 'Kunci / kredensial tertanam di kode', 'cwe' => 'CWE-321'],
        'weak_random'    => ['name' => 'Pembangkit angka acak lemah', 'cwe' => 'CWE-330'],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A03' => [
        'sqli'           => ['name' => 'SQL injection', 'cwe' => 'CWE-89'],
        'xss'            => ['name' => 'Cross-site scripting (XSS)', 'cwe' => 'CWE-79'],
        'os_command'     => ['name' => 'OS command injection', 'cwe' => 'CWE-78'],
        'code_injection' => ['name' => 'Code / template injection', 'cwe' => 'CWE-94'],
        'ldap'           => ['name' => 'LDAP injection', 'cwe' => 'CWE-90'],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A04' => [
        'file_upload'    => ['name' => 'Unggah file tanpa batasan', 'cwe' => 'CWE-434'],
        'error_info'     => ['name' => 'Informasi sensitif di pesan error', 'cwe' => 'CWE-209'],
        'business_logic' => ['name' => 'Celah logika bisnis', 'cwe' => null],
        'no_rate_limit'  => ['name' => 'Tanpa pembatasan percobaan / rate limiting', 'cwe' => null],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A05' => [
        'default_config' => ['name' => 'Konfigurasi atau kredensial bawaan', 'cwe' => null],
        'verbose_error'  => ['name' => 'Mode debug / pesan error terlalu detail', 'cwe' => null],
        'missing_headers'=> ['name' => 'Security header tidak ada', 'cwe' => null],
        'xxe'            => ['name' => 'XML external entity (XXE)', 'cwe' => 'CWE-611'],
        'open_service'   => ['name' => 'Layanan / port tidak perlu terbuka', 'cwe' => null],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A06' => [
        'outdated_lib'   => ['name' => 'Library / framework usang', 'cwe' => 'CWE-1104'],
        'known_cve'      => ['name' => 'Komponen dengan CVE yang sudah diketahui', 'cwe' => null],
        'unsupported'    => ['name' => 'Perangkat lunak tidak lagi didukung', 'cwe' => null],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A07' => [
        'weak_password'  => ['name' => 'Kebijakan password lemah', 'cwe' => 'CWE-521'],
        'brute_force'    => ['name' => 'Tanpa pembatasan login (brute force)', 'cwe' => 'CWE-307'],
        'session_fix'    => ['name' => 'Session fixation / session tidak aman', 'cwe' => 'CWE-384'],
        'improper_auth'  => ['name' => 'Autentikasi tidak sempurna', 'cwe' => 'CWE-287'],
        'no_mfa'         => ['name' => 'Tidak ada autentikasi multi-faktor', 'cwe' => null],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A08' => [
        'deserialization'=> ['name' => 'Deserialisasi tidak aman', 'cwe' => 'CWE-502'],
        'unsigned_update'=> ['name' => 'Update / paket tanpa verifikasi integritas', 'cwe' => 'CWE-494'],
        'untrusted_src'  => ['name' => 'Skrip dari sumber tidak tepercaya (tanpa SRI)', 'cwe' => 'CWE-829'],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A09' => [
        'no_logging'     => ['name' => 'Logging tidak memadai', 'cwe' => 'CWE-778'],
        'sensitive_logs' => ['name' => 'Data sensitif tercatat di log', 'cwe' => 'CWE-532'],
        'no_alerting'    => ['name' => 'Tidak ada monitoring / alert', 'cwe' => null],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
    'A10' => [
        'ssrf'           => ['name' => 'SSRF ke layanan internal', 'cwe' => 'CWE-918'],
        'blind_ssrf'     => ['name' => 'Blind SSRF', 'cwe' => 'CWE-918'],
        'other'          => ['name' => 'Lainnya', 'cwe' => null],
    ],
];