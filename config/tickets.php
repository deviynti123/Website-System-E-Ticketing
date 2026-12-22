<?php

return [

    /*
    | Batas waktu tutup otomatis dalam menit, dihitung sejak dokumen perbaikan terakhir
    | diunggah (tiket masuk tahap verifikasi). Kosong = mengikuti deadline (tanggal selesai).
    | Isi TICKET_AUTO_CLOSE_MINUTES=2 di .env untuk mencoba cepat.
    */
    'auto_close_minutes' => env('TICKET_AUTO_CLOSE_MINUTES') !== null ? (int) env('TICKET_AUTO_CLOSE_MINUTES') : null,

];
