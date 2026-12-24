<?php

/*
| Tombol "Sambungkan" di menu Integrasi (App\Services\Pusbin\Sambungan). `kirim` dan `baca` harus sama dengan config
| pusbin.aplikasi.KEB di Dashboard. Rekap per unit kerja (integrasi:tarik-unit) sengaja diserahkan ke jadwal malam karena lama.
*/
return [
    'kirim' => ['rekomendasi-jf' => 'rekomendasi JF', 'kebutuhan-jf' => 'angka kebutuhan JF'],
    'baca' => ['referensi', 'jf-agregat', 'jf-agregat-unit', 'jf-detail', 'ukom', 'pembinaan'],
    'acuan' => ['referensi:tautkan', 'referensi:isi-id-instansi', 'referensi:tautkan-jabatan'],
    'ambil' => ['integrasi:tarik-rekap', 'integrasi:tarik-rekap bezetting', 'integrasi:tarik-rekap pensiun'],
];
