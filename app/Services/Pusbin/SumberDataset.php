<?php

namespace App\Services\Pusbin;

/**
 * Satu kelas per dataset yang dikirim aplikasi ini ke DSB. Daftarkan di tabel integrasi_dataset (kelas_sumber).
 * ambilPerubahan() mengembalikan item yang berubah sejak $kursor (maks $batas item) dan kursor baru.
 * Kembalikan items kosong bila tidak ada lagi. Item mengikuti kontrak dataset DSB (GET /api/v1/ingest/{dataset}/schema),
 * dengan `versi` yang naik setiap data berubah. Jangan memuat email, nomor HP, atau isi bebas yang berisi data pribadi (A8).
 */
interface SumberDataset
{
    public function kode(): string;

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber;
}
