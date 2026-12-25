<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\InstansiPembina;
use App\Models\JfJabatanPokok;
use App\Services\PosisiInstansiService;
use App\Support\SalinanBezetting;
use App\Support\Waktu;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/** Monev posisi instansi (JF MASN): penetapan KemenPANRB, atau rekomendasi BKN bila belum ditetapkan, melawan bezetting kini. */
class PosisiInstansiController extends Controller
{
    private const PER_HALAMAN = 25;

    public const URUT = ['kurang' => 'Kekurangan terbanyak', 'persen' => 'Keterisian terendah', 'nama' => 'Nama instansi'];

    public function index(PosisiInstansiService $service)
    {
        $pembina = $this->pembina();
        $id = $this->pembinaId($pembina);
        $semua = $this->milikPengguna($id ? $service->semua($id, request('jabatan')) : collect());
        $baris = $this->saring($semua);
        $halaman = max(1, request()->integer('page', 1));

        return inertia('PosisiInstansi/Index', [
            'datas' => (new LengthAwarePaginator($baris->forPage($halaman, self::PER_HALAMAN)->map(fn ($b) => collect($b)->except('jabatan'))->values(), $baris->count(), self::PER_HALAMAN, $halaman,
                ['path' => request()->url(), 'query' => request()->except('page')]))->toArray(),
            'ringkasan' => $service->ringkasan($semua),
            'pembinaOptions' => $pembina->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama])->values(), 'pembinaId' => $id,
            'jabatanOptions' => $id ? JfJabatanPokok::where('pembina_id', $id)->where('is_active', true)->orderBy('urutan')->pluck('nama') : [],
            'label' => ['tahap' => PosisiInstansiService::TAHAP, 'keisian' => PosisiInstansiService::KEISIAN, 'urut' => self::URUT],
            'filters' => request()->only('q', 'jabatan', 'tahap', 'keisian', 'urut'),
            'salinanBezetting' => SalinanBezetting::status($id),
        ]);
    }

    public function show(string $kunci, PosisiInstansiService $service)
    {
        $id = $this->pembinaId($this->pembina());
        $data = $id ? $service->semua($id)->firstWhere('kunci', mb_strtolower($kunci)) : null;
        abort_unless($data, 404);
        abort_if($this->milikPengguna(collect([$data]))->isEmpty(), 403, 'Data ini bukan milik instansi Anda.');

        return inertia('PosisiInstansi/Show', [
            'data' => $data, 'riwayat' => $service->riwayat($id, $data['kunci']), 'pembinaId' => $id,
            'label' => ['tahap' => PosisiInstansiService::TAHAP, 'keisian' => PosisiInstansiService::KEISIAN],
            'salinanBezetting' => SalinanBezetting::status($id),
        ]);
    }

    /** Unduh sesuai penyaring: satu baris per instansi × jabatan. */
    public function unduh(PosisiInstansiService $service)
    {
        $id = $this->pembinaId($this->pembina());
        abort_unless($id, 404);
        $isi = [];
        foreach ($this->saring($this->milikPengguna($service->semua($id, request('jabatan')))) as $i) {
            foreach ($i['jabatan'] as $j) {
                $isi[] = [$i['nama'], $i['pokja'], $j['nama'], PosisiInstansiService::TAHAP[$j['tahap']], $j['sumber'], $j['patokan'], $j['bezetting'],
                    $j['bezetting'] === null ? null : ($i['asal'] === 'dashboard' ? 'Dashboard' : 'Saat rekomendasi'), $j['minimal'] ? 'Ya' : null,
                    $j['patokan'] === null || $j['bezetting'] === null ? null : $j['kurang'], $j['patokan'] === null || $j['bezetting'] === null ? null : $j['lebih'], PosisiInstansiService::KEISIAN[$j['keisian']]];
            }
        }

        return Excel::download(new ArrayExport(['Instansi', 'Pokja', 'Jabatan', 'Tahap', 'Patokan', 'Jumlah patokan', 'Bezetting', 'Asal bezetting', 'Ada angka disamarkan', 'Kurang', 'Lebih', 'Keterisian'], $isi),
            'posisi-instansi-jf-'.Waktu::kini()->format('Ymd').'.xlsx');
    }

    private function pembina(): Collection
    {
        $user = request()->user();

        return InstansiPembina::where('is_active', true)->when($user->isScopedToPembina(), fn ($q) => $q->where('id', $user->pembina_id))->orderBy('nama')->get();
    }

    private function pembinaId(Collection $pembina): ?int
    {
        $diminta = request()->integer('pembina_id');

        return $pembina->contains('id', $diminta) ? $diminta : $pembina->first()?->id;
    }

    private function milikPengguna(Collection $semua): Collection
    {
        $user = request()->user();

        return $user->isScopedToInstansi() ? $semua->filter(fn ($i) => $i['instansi_id'] !== null && (int) $i['instansi_id'] === (int) $user->instansi_id)->values() : $semua;
    }

    private function saring(Collection $semua): Collection
    {
        $hasil = $semua
            ->when(request('q'), fn ($c, $q) => $c->filter(fn ($i) => str_contains(mb_strtolower($i['nama']), mb_strtolower($q))))
            ->when(request('tahap'), fn ($c, $t) => $c->where('tahap', $t))
            ->when(request('keisian'), fn ($c, $t) => $c->where('keisian', $t));

        return (match (request('urut', 'kurang')) {
            'nama' => $hasil,
            'persen' => $hasil->sortBy(fn ($i) => $i['persen'] ?? 1000),
            default => $hasil->sortByDesc('kurang'),
        })->values();
    }
}
