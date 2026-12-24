<?php

namespace App\Services;

use App\Support\Waktu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan rekam jejak kebutuhan vs existing per posisi untuk periode (bulan) berjalan.
 * Dijalankan harian lewat scheduler; baris bulan berjalan ditimpa sehingga
 * setiap bulan menyimpan kondisi terakhirnya.
 */
class SnapshotService
{
    public function __construct(private MonitoringService $monitoring) {}

    public function ambil(?Carbon $tanggal = null, ?int $instansiId = null): int
    {
        $periode = ($tanggal ?? Waktu::kini())->copy()->startOfMonth()->toDateString();
        $filters = $instansiId ? ['instansi_id' => $instansiId] : [];

        // posisi yang existing-nya belum diketahui (unit belum dipadankan) tidak direkam sebagai 0
        $rows = $this->monitoring->positionsQuery($filters)->where('p.eks_ada', 1)->get()->map(fn ($p) => [
            'periode' => $periode,
            'instansi_id' => $p->instansi_id,
            'unit_kerja_id' => $p->unit_kerja_id,
            'jabatan_id' => $p->jabatan_id,
            'kebutuhan' => (int) $p->kebutuhan,
            'existing' => (int) $p->existing,
            'pensiun' => 0,
            'formasi' => (int) $p->formasi,
            'diambil_at' => now(),
        ]);

        DB::transaction(function () use ($periode, $instansiId, $rows) {
            DB::table('bezetting_snapshots')->where('periode', $periode)
                ->when($instansiId, fn ($q) => $q->where('instansi_id', $instansiId))->delete();
            foreach ($rows->chunk(500) as $chunk) {
                DB::table('bezetting_snapshots')->insert($chunk->all());
            }
        });

        return $rows->count();
    }

    /** Tren bulanan kebutuhan vs existing (agregat); bulan berjalan dihitung langsung (live). */
    public function tren(array $filters, int $bulan = 12): array
    {
        $mulai = Waktu::kini()->startOfMonth()->subMonths($bulan - 1);

        $rows = DB::table('bezetting_snapshots')
            ->where('periode', '>=', $mulai->toDateString())
            ->where('periode', '<', Waktu::kini()->startOfMonth()->toDateString())
            ->whereIn('instansi_id', DB::table('instansis')->where('is_active', true)->select('id'))
            ->when($filters['instansi_id'] ?? null, fn ($q, $i) => $q->where('instansi_id', $i))
            ->when($filters['unit_ids'] ?? null, fn ($q, $ids) => $q->whereIn('unit_kerja_id', $ids))
            ->groupBy('periode')
            ->selectRaw('periode, SUM(kebutuhan) as kebutuhan, SUM(existing) as existing,
                SUM(CASE WHEN kebutuhan > existing THEN kebutuhan - existing ELSE 0 END) as kurang,
                SUM(CASE WHEN existing > kebutuhan THEN existing - kebutuhan ELSE 0 END) as lebih')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->periode, 0, 7));

        $live = $this->monitoring->summary($filters);
        $hasil = [];

        for ($i = 0; $i < $bulan; $i++) {
            $p = $mulai->copy()->addMonths($i);
            $key = $p->format('Y-m');
            $row = $key === Waktu::kini()->format('Y-m') ? (object) $live : $rows->get($key);

            $hasil[] = [
                'periode' => $key,
                'label' => $p->translatedFormat('M Y'),
                'ada_data' => (bool) $row,
                'kebutuhan' => $row ? (int) $row->kebutuhan : null,
                'existing' => $row ? (int) $row->existing : null,
                'kurang' => $row ? (int) $row->kurang : null,
                'lebih' => $row ? (int) $row->lebih : null,
            ];
        }

        return $hasil;
    }
}
