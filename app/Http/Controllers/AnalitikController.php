<?php

namespace App\Http\Controllers;

use App\Models\Peringatan;
use App\Models\UnitKerja;
use App\Services\Dashboard\RekapDashboardService;
use App\Services\MonitoringService;
use App\Services\SnapshotService;
use App\Support\Referensi;
use Illuminate\Support\Facades\DB;

/** Dashboard data (agregat): tren, komposisi per jenis jabatan, pensiun menurut Dashboard, dan peta panas pemenuhan. */
class AnalitikController extends Controller
{
    public function __invoke(MonitoringService $monitoring, SnapshotService $snapshot)
    {
        $instansiId = $this->selectedInstansiId();
        if ($instansiId) {
            $this->authorizeInstansi($instansiId);
        }
        $filters = array_filter(['instansi_id' => $instansiId]);

        return inertia('Analitik/Index', [
            'filters' => ['instansi_id' => $instansiId],
            'instansiOptions' => $this->instansiOptions(),
            'summary' => fn () => $monitoring->summary($filters),
            'tren' => fn () => $snapshot->tren($filters, 12),
            'komposisi' => fn () => $this->komposisi($monitoring, $filters),
            'pensiunPerTahun' => fn () => $this->pensiunPerTahun($instansiId),
            'heatmap' => fn () => $this->heatmap($monitoring, $instansiId),
            'peringatanTingkat' => fn () => $this->scoped(Peringatan::query())->whereIn('status', ['aktif', 'ditindaklanjuti'])
                ->when($instansiId, fn ($q) => $q->where('instansi_id', $instansiId))
                ->selectRaw('tingkat, COUNT(*) as jumlah')->groupBy('tingkat')->pluck('jumlah', 'tingkat'),
            'updatedAt' => fn () => now()->toIso8601String(),
        ]);
    }

    /** Jumlah existing per jenis jabatan (agregat Dashboard lewat padanan unit). */
    private function komposisi(MonitoringService $monitoring, array $filters): array
    {
        $perJenis = $monitoring->byJenisJabatan($filters)->keyBy('jenis');

        return [
            'jenis' => collect(Referensi::JENIS_JABATAN)->map(fn ($l, $k) => ['label' => $l, 'jumlah' => (int) ($perJenis[$k]['existing'] ?? 0)])->values(),
        ];
    }

    /** Pensiun JF per tahun menurut Dashboard (agregat; sel disamarkan tidak dihitung, ditandai minimal). */
    private function pensiunPerTahun(?int $instansiId): array
    {
        $siasn = $instansiId ? DB::table('instansis')->where('id', $instansiId)->value('siasn_instansi_id') : null;
        if ($instansiId) {
            $d = app(RekapDashboardService::class)->pensiunUntukInstansi($siasn);
            if (! $d || ! $d['ber_id']) {
                return ['ada_data' => false, 'tahun' => []];
            }
            $tahun = [];
            foreach ($d['jabatan'] as $j) {
                foreach ($j['sel'] as $th => $sel) {
                    $tahun[$th]['jumlah'] = ($tahun[$th]['jumlah'] ?? 0) + $sel['jumlah'];
                    $tahun[$th]['minimal'] = ($tahun[$th]['minimal'] ?? false) || $sel['minimal'];
                }
            }
            ksort($tahun);

            return ['ada_data' => true, 'tahun' => collect($tahun)->map(fn ($v, $th) => ['tahun' => (int) $th, 'jumlah' => $v['jumlah'], 'minimal' => $v['minimal']])->values()->all()];
        }
        $rows = DB::table('pensiun_dashboard')->groupBy('tahun_pensiun')
            ->selectRaw('tahun_pensiun, SUM(jumlah) as n, SUM(CASE WHEN jumlah IS NULL THEN 1 ELSE 0 END) as samar')->orderBy('tahun_pensiun')->get();

        return ['ada_data' => $rows->isNotEmpty(), 'tahun' => $rows->map(fn ($r) => ['tahun' => (int) $r->tahun_pensiun, 'jumlah' => (int) $r->n, 'minimal' => $r->samar > 0])->all()];
    }

    /**
     * Peta panas % pemenuhan: baris = instansi (nasional) atau unit eselon II ke atas (instansi),
     * kolom = jenis jabatan.
     */
    private function heatmap(MonitoringService $monitoring, ?int $instansiId): array
    {
        $kolom = collect(Referensi::JENIS_JABATAN)->except(['jpt_utama', 'jpt_madya'])->all();

        if ($instansiId) {
            $units = UnitKerja::where('instansi_id', $instansiId)->where(fn ($q) => $q->whereNull('parent_id')
                ->orWhereIn('parent_id', UnitKerja::where('instansi_id', $instansiId)->whereNull('parent_id')->pluck('id')))
                ->orderBy('urutan')->get(['id', 'nama']);
            $barisDef = $units->map(fn ($u) => ['id' => $u->id, 'nama' => $u->nama, 'filters' => ['instansi_id' => $instansiId, 'unit_ids' => UnitKerja::descendantIds($u->id)]]);
        } else {
            $barisDef = $this->instansiOptions()->map(fn ($i) => ['id' => $i->id, 'nama' => $i->nama, 'filters' => ['instansi_id' => $i->id]]);
        }

        $baris = $barisDef->map(function ($b) use ($monitoring, $kolom) {
            $perJenis = $monitoring->byJenisJabatan($b['filters'])->keyBy('jenis');

            return [
                'id' => $b['id'],
                'nama' => $b['nama'],
                'sel' => collect($kolom)->map(fn ($l, $k) => [
                    'persen' => $perJenis[$k]['persentase'] ?? null,
                    'kebutuhan' => $perJenis[$k]['kebutuhan'] ?? 0,
                    'existing' => $perJenis[$k]['existing'] ?? 0,
                ])->all(),
            ];
        })->values();

        return ['kolom' => $kolom, 'baris' => $baris, 'mode' => $instansiId ? 'unit' : 'instansi'];
    }
}
