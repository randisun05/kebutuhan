<?php

namespace Database\Seeders;

use App\Models\Instansi;
use App\Services\Dashboard\BezettingUnitService;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pengganti Dashboard untuk paket uji coba dan gambar tutorial (docs/pengujian/uji-coba, scripts/uji-existing.php): mengisi referensi ID
 * dan agregat JF per unit yang biasanya ditarik dari Dashboard. Penyimpanannya memakai BezettingUnitService asli. Semua data TIRUAN.
 */
class ExistingUjiCoba
{
    /** ID SIASN tiruan => nama; menjadi pilihan di form Instansi dan Jabatan. */
    private const REFERENSI = [
        'instansi' => ['UJI-INSTANSI-01' => 'Pemerintah Kabupaten Uji Coba', 'UJI-INSTANSI-02' => 'Kementerian Administrasi Contoh'],
        'jabatan-fungsional' => [
            'UJI-JF-ASDM-1' => 'Analis Sumber Daya Manusia Aparatur Ahli Pertama', 'UJI-JF-ASDM-2' => 'Analis Sumber Daya Manusia Aparatur Ahli Muda',
            'UJI-JF-PRAKOM-1' => 'Pranata Komputer Ahli Pertama', 'UJI-JF-PRAKOM-T' => 'Pranata Komputer Terampil', 'UJI-JF-STAT-1' => 'Statistisi Ahli Pertama',
        ],
    ];

    /** Nama unit sengaja sedikit berbeda dari berkas unit kerja: unit ketiga harus dipadankan manual. */
    private const UNIT = ['A' => 'BADAN KEPEGAWAIAN DAN PENGEMBANGAN SDM', 'B' => 'Bid. Pengadaan dan Informasi Kepegawaian', 'C' => 'Bidang Aptika', 'P' => 'Pusat Data dan Informasi'];

    /** Tahap => [ID instansi, [unit, jabatan, jumlah][]]. */
    public const TAHAP = [
        'awal' => ['UJI-INSTANSI-01', [['A', 'ASDM-1', 2], ['B', 'ASDM-2', 2], ['C', 'PRAKOM-1', 1], ['C', 'PRAKOM-T', 3]]],
        'mutasi' => ['UJI-INSTANSI-01', [['A', 'ASDM-1', 2], ['B', 'ASDM-2', 2], ['B', 'PRAKOM-T', 1], ['C', 'PRAKOM-1', 1], ['C', 'PRAKOM-T', 2]]],
        'seleksi' => ['UJI-INSTANSI-01', [['A', 'ASDM-1', 3], ['B', 'ASDM-2', 2], ['B', 'PRAKOM-T', 1], ['C', 'PRAKOM-1', 3], ['C', 'PRAKOM-T', 2]]],
        'tutorial' => ['UJI-INSTANSI-02', [['P', 'PRAKOM-1', 1]]],
        'tutorial-akhir' => ['UJI-INSTANSI-02', [['P', 'PRAKOM-1', 2]]],
    ];

    /** Isi referensi ID agar dapat dipilih di form Instansi dan Jabatan. */
    public static function referensi(): string
    {
        self::pastikanLokal();
        foreach (self::REFERENSI as $jenis => $butir) {
            DB::table('referensi_jenis')->insertOrIgnore(['kode' => $jenis, 'nama' => $jenis, 'sumber' => 'uji', 'created_at' => now(), 'updated_at' => now()]);
            $id = DB::table('referensi_jenis')->where('kode', $jenis)->value('id');
            foreach ($butir as $kode => $nama) {
                DB::table('referensi_item')->insertOrIgnore(['jenis_id' => $id, 'kode' => $kode, 'nama' => $nama, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return 'Referensi ID instansi dan jabatan tiruan siap dipilih.';
    }

    /** Ganti salinan agregat instansi uji dengan angka tahap itu, seolah baru ditarik dari Dashboard. */
    public static function tarik(string $tahap): string
    {
        self::pastikanLokal();
        [$kode, $isi] = self::TAHAP[$tahap] ?? throw new RuntimeException("Tahap {$tahap} tidak dikenal. Pilihan: referensi, ".implode(', ', array_keys(self::TAHAP)).'.');
        $instansi = Instansi::where('siasn_instansi_id', $kode)->first()
            ?? throw new RuntimeException("Belum ada instansi dengan ID Instansi SIASN {$kode}. Kerjakan tahap 1 skenario dahulu.");

        $data = array_map(fn ($b) => ['unor_id' => "UJI-UNOR-{$b[0]}", 'unor_nama' => self::UNIT[$b[0]], 'jabatan_siasn_id' => "UJI-JF-{$b[1]}", 'jumlah' => $b[2]], $isi);
        $dashboard = new class($data) extends PusbinClient
        {
            public function __construct(private array $data) {}

            public function ambil(string $path, array $query = []): array
            {
                return ['data' => $this->data, 'meta' => ['has_more' => false]];
            }
        };
        $hasil = (new BezettingUnitService($dashboard))->tarik($instansi);
        if ($hasil['gagal']) {
            throw new RuntimeException(implode('; ', $hasil['gagal']));
        }

        return "Existing {$instansi->nama} (tahap {$tahap}): ".array_sum(array_column($data, 'jumlah')).' JF.';
    }

    private static function pastikanLokal(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Ditolak: data tiruan hanya untuk APP_ENV=local.');
        }
    }
}
