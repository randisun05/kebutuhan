<?php

namespace App\Http\Controllers;

use App\Exports\MonitoringExport;
use App\Models\Instansi;
use App\Models\Jabatan;
use App\Models\KebutuhanSementara;
use App\Models\KebutuhanSementaraBatch;
use App\Models\UnitKerja;
use App\Services\Ai\AsistenAi;
use App\Services\Dashboard\BandingInstansiService;
use App\Services\Dashboard\RekapDashboardService;
use App\Services\MonitoringService;
use App\Services\SaranUsulanService;
use App\Support\Referensi;
use App\Support\Waktu;
use Maatwebsite\Excel\Facades\Excel;

class MonitoringController extends Controller
{
    public function __construct(private MonitoringService $monitoring) {}

    /** Rekap seluruh instansi: mana yang kekurangan (kosong) dan kelebihan (gemuk). */
    public function index()
    {
        $user = request()->user();
        if ($user->isScopedToInstansi()) {
            return redirect()->route('monitoring.instansi', $user->instansi_id);
        }

        $filters = $this->filters();
        $rows = $this->monitoring->byInstansi($filters);

        $sort = request('sort', 'kurang');
        $rows = in_array($sort, ['kurang', 'lebih', 'kebutuhan', 'existing', 'jabatan_kosong', 'persentase'], true)
            ? $rows->sortByDesc(fn ($r) => $r[$sort] ?? -1)->values()
            : $rows;

        return inertia('Monitoring/Index', [
            'filters' => $filters + ['sort' => $sort],
            'jenisOptions' => Referensi::options(Referensi::JENIS_JABATAN),
            'summary' => fn () => $this->monitoring->summary($filters),
            'rows' => fn () => $rows,
            'updatedAt' => fn () => now()->toIso8601String(),
        ]);
    }

    /** Breakdown satu instansi per unit kerja (hierarki) dan per jenis jabatan. */
    public function instansi(Instansi $instansi)
    {
        $this->authorizeInstansi($instansi->id);
        $filters = $this->filters();

        return inertia('Monitoring/Instansi', [
            'instansi' => $instansi->only(['id', 'kode', 'nama', 'jenis', 'jalur_kebutuhan', 'kebutuhan_perlu_persetujuan']),
            // rekap ukom dan pembinaan instansi ini dari salinan Dashboard (informasi saja)
            'rekapDashboard' => fn () => app(RekapDashboardService::class)->untukInstansi($instansi->siasn_instansi_id),
            // bezetting JF agregat Dashboard (sel disamarkan = "<5", total "minimal"); tidak masuk hitungan kebutuhan
            'bezettingDashboard' => fn () => app(RekapDashboardService::class)->bezettingUntukInstansi($instansi->siasn_instansi_id),
            'bandingJf' => fn () => app(BandingInstansiService::class)->untukInstansi($instansi),
            'pensiunDashboard' => fn () => app(RekapDashboardService::class)->pensiunUntukInstansi($instansi->siasn_instansi_id),
            'bolehAtur' => in_array(request()->user()->role?->value, ['admin', 'operator_instansi'], true),
            'filters' => $filters,
            'jenisOptions' => Referensi::options(Referensi::JENIS_JABATAN),
            'summary' => fn () => $this->monitoring->summary($filters + ['instansi_id' => $instansi->id]),
            'units' => fn () => $this->monitoring->byUnit($instansi->id, $filters),
            'perJenis' => fn () => $this->monitoring->byJenisJabatan($filters + ['instansi_id' => $instansi->id]),
            'kesiapan' => fn () => app(SaranUsulanService::class)->kesiapanAbk($instansi->id),
            // pengisian massal terakhir yang masih dapat dibatalkan
            'batchTerakhir' => fn () => KebutuhanSementaraBatch::where('instansi_id', $instansi->id)->whereNull('dibatalkan_at')
                ->where('created_at', '>=', now()->subDays(30))->latest('id')->first(['uuid', 'jumlah_dibuat', 'sumber', 'created_at']),
            // isian operator yang menunggu persetujuan (hanya administrator)
            'menunggu' => fn () => request()->user()->isAdmin()
                ? KebutuhanSementara::with('unitKerja:id,nama', 'jabatan:id,nama')->where('instansi_id', $instansi->id)->where('status', 'menunggu')->limit(200)->get()
                : [],
            // analisis AI terakhir yang tersimpan (tidak memanggil AI)
            'analisisAi' => fn () => app(AsistenAi::class)->analisisMonitoringTersimpan($instansi, array_intersect_key($filters, ['jenis' => 1, 'q' => 1])),
            'updatedAt' => fn () => now()->toIso8601String(),
        ]);
    }

    /** Rincian per jabatan pada satu unit kerja (opsional termasuk sub-unit). */
    public function unit(UnitKerja $unit)
    {
        $this->authorizeInstansi($unit->instansi_id);

        $withChildren = request()->boolean('sub', true);
        $filters = $this->filters() + [
            'instansi_id' => $unit->instansi_id,
            'unit_ids' => $withChildren ? UnitKerja::descendantIds($unit->id) : [$unit->id],
        ];

        return inertia('Monitoring/Unit', [
            'unit' => $unit->load('instansi:id,nama', 'parent:id,nama')->only(['id', 'nama', 'kode', 'eselon', 'instansi', 'parent', 'instansi_id']),
            'filters' => array_diff_key($filters, ['unit_ids' => 1, 'instansi_id' => 1]) + ['sub' => $withChildren],
            'jenisOptions' => Referensi::options(Referensi::JENIS_JABATAN),
            'summary' => fn () => $this->monitoring->summary($filters),
            'positions' => fn () => $this->monitoring->positions($filters, 2000),
            // kebutuhan sementara pada unit ini (dipakai selama posisi belum punya ABK final)
            'sementara' => fn () => KebutuhanSementara::whereIn('unit_kerja_id', $filters['unit_ids'])
                ->get(['id', 'unit_kerja_id', 'jabatan_id', 'jumlah', 'dasar', 'status', 'updated_at'])
                ->keyBy(fn ($k) => $k->unit_kerja_id.'-'.$k->jabatan_id),
            'bolehAtur' => in_array(request()->user()->role?->value, ['admin', 'operator_instansi'], true),
            'jabatanOptions' => fn () => Jabatan::where('is_active', true)->orderBy('jenis')->orderBy('nama')->get(['id', 'nama']),
            'updatedAt' => fn () => now()->toIso8601String(),
        ]);
    }

    public function export()
    {
        $filters = $this->filters();
        if ($id = $this->selectedInstansiId()) {
            $filters['instansi_id'] = $id;
        }

        return Excel::download(
            new MonitoringExport($this->monitoring->positions($filters, 100000)),
            'monitoring-kebutuhan-'.Waktu::kini()->format('Ymd-His').'.xlsx'
        );
    }

    private function filters(): array
    {
        return array_filter([
            'jenis' => request('jenis'),
            'status' => request('status'),
            'q' => request('q'),
        ]);
    }
}
