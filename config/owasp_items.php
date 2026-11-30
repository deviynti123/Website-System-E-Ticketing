<?php

/*
 * Subkategori (jenis temuan) per kategori OWASP Top 10 (2021).
 * Mengacu ke CWE yang dipetakan OWASP. Ini daftar ringkas yang umum ditemui,
 * bukan daftar lengkap: cocokkan dengan https://owasp.org/Top10 sebelum dipakai resmi.
 * Kunci boleh berupa kode CWE atau kode bebas; kolom "Lainnya" selalu tersedia di tampilan.
 */
return [
    'A01' => [
        'CWE-22'  => 'Path Traversal',
        'CWE-284' => 'Improper Access Control',
        'CWE-285' => 'Improper Authorization',
        'CWE-352' => 'Cross-Site Request Forgery (CSRF)',
        'CWE-425' => 'Direct Request (Forced Browsing)',
        'CWE-548' => 'Directory Listing Exposure',
        'CWE-601' => 'Open Redirect',
        'CWE-639' => 'Insecure Direct Object Reference (IDOR)',
        'CWE-862' => 'Missing Authorization',
        'CWE-863' => 'Incorrect Authorization',
    ],
    'A02' => [
        'CWE-259' => 'Hard-coded Password',
        'CWE-319' => 'Cleartext Transmission of Sensitive Data',
        'CWE-321' => 'Hard-coded Cryptographic Key',
        'CWE-326' => 'Inadequate Encryption Strength',
        'CWE-327' => 'Broken or Risky Cryptographic Algorithm',
        'CWE-328' => 'Weak Hash',
        'CWE-330' => 'Insufficiently Random Values',
        'CWE-759' => 'Hash Without Salt',
    ],
    'A03' => [
        'CWE-79'  => 'Cross-Site Scripting (XSS)',
        'CWE-89'  => 'SQL Injection',
        'CWE-78'  => 'OS Command Injection',
        'CWE-90'  => 'LDAP Injection',
        'CWE-94'  => 'Code Injection',
        'CWE-917' => 'Expression Language Injection',
    ],
    'A04' => [
        'CWE-209' => 'Sensitive Information in Error Message',
        'CWE-256' => 'Plaintext Storage of Password',
        'CWE-434' => 'Unrestricted File Upload',
        'CWE-522' => 'Insufficiently Protected Credentials',
        'CWE-799' => 'No Rate Limiting (Interaction Frequency)',
        'CWE-840' => 'Business Logic Error',
    ],
    'A05' => [
        'CWE-16'  => 'Security Misconfiguration',
        'CWE-260' => 'Password in Configuration File',
        'CWE-611' => 'XML External Entity (XXE)',
        'CWE-614' => 'Cookie Without Secure Flag',
        'CWE-756' => 'Missing Custom Error Page',
        'CWE-942' => 'Permissive Cross-Domain Policy (CORS)',
    ],
    'A06' => [
        'OUTDATED_LIB' => 'Library atau framework versi usang',
        'KNOWN_CVE'    => 'Komponen dengan CVE yang diketahui',
        'CWE-1104'     => 'Komponen tidak lagi dipelihara',
        'OUTDATED_CMS' => 'CMS atau plugin usang',
    ],
    'A07' => [
        'CWE-287' => 'Improper Authentication',
        'CWE-306' => 'Missing Authentication for Critical Function',
        'CWE-307' => 'No Brute-Force Protection',
        'CWE-384' => 'Session Fixation',
        'CWE-521' => 'Weak Password Requirements',
        'CWE-613' => 'Insufficient Session Expiration',
        'CWE-640' => 'Weak Password Recovery',
        'CWE-798' => 'Hard-coded Credentials',
    ],
    'A08' => [
        'CWE-345' => 'Insufficient Verification of Data Authenticity',
        'CWE-494' => 'Download of Code Without Integrity Check',
        'CWE-502' => 'Insecure Deserialization',
        'CWE-829' => 'Inclusion of Untrusted Functionality',
        'CWE-915' => 'Mass Assignment',
    ],
    'A09' => [
        'CWE-117' => 'Log Injection',
        'CWE-223' => 'Omission of Security-relevant Information',
        'CWE-532' => 'Sensitive Information in Log File',
        'CWE-778' => 'Insufficient Logging',
    ],
    'A10' => [
        'CWE-918' => 'Server-Side Request Forgery (SSRF)',
    ],
];