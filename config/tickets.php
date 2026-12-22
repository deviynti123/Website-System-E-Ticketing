<?php

return [

    /*
    | Batas waktu tutup otomatis dalam menit, dihitung sejak dokumen perbaikan terakhir
    | diunggah (tiket masuk tahap verifikasi). Bawaan 2 menit; ubah lewat TICKET_AUTO_CLOSE_MINUTES
    | di .env, atau isi kosong (TICKET_AUTO_CLOSE_MINUTES=) untuk mengikuti deadline tanggal selesai.
    */
    'auto_close_minutes' => env('TICKET_AUTO_CLOSE_MINUTES', 2) === '' ? null : (int) env('TICKET_AUTO_CLOSE_MINUTES', 2),

];
