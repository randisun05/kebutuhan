<?php

namespace App\Http\Controllers;

use App\Enums\UsulanStatus;
use App\Models\Instansi;
use App\Models\Penetapan;
use App\Models\Peringatan;
use App\Models\Usulan;
use App\Services\Dashboard\BandingInstansiService;
use App\Services\Dashboard\RekapDashboardService;
use App\Services\MonitoringService;
use App\Support\MenuUmum;
use App\Support\Referensi;

class DashboardController extends Controller
{
    public function __invoke(MonitoringService $monitoring)
    {
        // menu semua pegawai disembunyikan: halaman utama = posisi instansi JF
        if (! MenuUmum::tampil()) {
            session()->reflash();

            return redirect('/posisi-instansi');
        }

        $filters = array_filter([
            'instansi_id' => $this->selectedInstansiId(),
            'jenis' => request('jenis'),
        ]);

        $usulanPerStatus = $this->scoped(Usulan::query())
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return inertia('Dashboard/Index', [
            'filters' => $filters,
            'instansiOptions' => $this->instansiOptions(),
            'jenisOptions' => Referensi::options(Referensi::JENIS_JABATAN),
            'summary' => fn () => $monitoring->summary($filters),
            'perInstansi' => fn () => $monitoring->byInstansi($filters)
                ->sortByDesc(fn ($r) => $r['kurang'] + $r['lebih'])->values(),
            'perJenis' => fn () => $monitoring->byJenisJabatan($filters),
            'usulan' => fn () => collect(UsulanStatus::cases())->map(fn ($s) => [
                'status' => $s->value,
                'label' => $s->label(),
                'color' => $s->color(),
                'jumlah' => (int) ($usulanPerStatus[$s->value] ?? 0),
            ]),
            'penetapanTerbaru' => fn () => $this->scoped(Penetapan::query())
                ->with('instansi:id,nama')
                ->latest('tanggal_sk')->limit(5)
                ->get(['id', 'usulan_id', 'instansi_id', 'nomor_sk', 'tanggal_sk', 'total_ditetapkan']),
            'peringatanTerbaru' => fn () => $this->scoped(Peringatan::query())->where('status', 'aktif')
                ->whereIn('tingkat', ['kritis', 'tinggi'])
                ->when($filters['instansi_id'] ?? null, fn ($q, $i) => $q->where('instansi_id', $i))
                ->orderByRaw("CASE tingkat WHEN 'kritis' THEN 1 ELSE 2 END")->latest('pertama_terdeteksi_at')
                ->limit(5)->get(['id', 'kode', 'tingkat', 'judul', 'pesan', 'url']),
            // kartu "dari ekosistem": agregat seluruh instansi, atau satu instansi bila dashboard difilter / pengguna operator instansi
            'ekosistem' => fn () => $this->ekosistem($filters['instansi_id'] ?? null),
            'bandingJf' => fn () => app(BandingInstansiService::class)->ringkasan(isset($filters['instansi_id']) ? (int) $filters['instansi_id'] : null),
            'updatedAt' => fn () => now()->toIso8601String(),
        ]);
    }

    private function ekosistem(?int $instansiId): ?array
    {
        $rekap = app(RekapDashboardService::class);
        if (! $instansiId) {
            return ['lingkup' => 'semua', 'rekap' => $rekap->agregat()];
        }
        $this->authorizeInstansi($instansiId);
        $instansi = Instansi::find($instansiId, ['id', 'nama', 'siasn_instansi_id']);

        return ['lingkup' => 'instansi', 'nama' => $instansi?->nama, 'rekap' => $rekap->untukInstansi($instansi?->siasn_instansi_id)];
    }
}
