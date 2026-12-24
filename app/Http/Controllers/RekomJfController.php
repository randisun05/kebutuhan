<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\RekomJf;
use App\Services\RekomJfImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

/** Data historis JF MASN: bezetting, rekomendasi BKN, dan penetapan MenPAN (baca-saja, hasil impor Excel). */
class RekomJfController extends Controller
{
    private const FILTER = ['q', 'jabatan', 'jenis', 'pokja', 'status', 'menpan', 'tahun'];

    public function index()
    {
        $ringkasan = $this->query()->toBase()->selectRaw('COUNT(*) as baris, COUNT(DISTINCT instansi_nama) as instansi,
            COALESCE(SUM(bezetting_total), 0) as bezetting, COALESCE(SUM(rekom_total), 0) as rekom, COALESCE(SUM(penetapan_total), 0) as penetapan,
            COUNT(rekom_total) as baris_rekom, COUNT(penetapan_total) as baris_penetapan')->first();

        $datas = $this->query()->orderBy('id')->paginate(25)->withQueryString();
        if ($this->operator()) {
            $datas->getCollection()->makeHidden('catatan'); // catatan internal tim data
        }

        $opsi = fn (string $kolom) => $this->scoped(RekomJf::query())->whereNotNull($kolom)->distinct()->orderBy($kolom)->pluck($kolom);

        return inertia('RekomJf/Index', [
            'datas' => $datas,
            'filters' => request()->only(self::FILTER),
            'ringkasan' => array_map('intval', (array) $ringkasan),
            'opsi' => [
                'jabatan' => $opsi('jabatan_nama'), 'jenis' => $opsi('jenis_instansi'), 'pokja' => $opsi('pokja'),
                'status' => $opsi('status_rekom'), 'menpan' => $opsi('status_menpan'), 'tahun' => $opsi('tahun_rekom')->reverse()->values(),
            ],
            'jenisLabel' => RekomJf::JENIS_INSTANSI,
            'jenjang' => RekomJf::JENJANG,
            'diimpor' => RekomJf::query()->latest('id')->first(['created_at'])?->created_at,
            'canImport' => (bool) request()->user()->isAdmin(),
        ]);
    }

    public function import(Request $request, RekomJfImporter $importer)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx|max:20480'], [
            'file.uploaded' => 'Berkas gagal diunggah. Batas unggah server saat ini '.ini_get('upload_max_filesize').'; minta pengelola server menaikkannya atau mengimpor lewat perintah rekom-jf:impor.',
        ]);

        try {
            $hasil = $importer->impor($request->file('file')->getRealPath());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        activity('master')->log("Impor data rekomendasi JF MASN: {$hasil['baris']} baris");

        return redirect()->route('rekom-jf.index')
            ->with($hasil['peringatan'] ? 'warning' : 'success', "{$hasil['baris']} baris dari {$hasil['instansi']} instansi diimpor; {$hasil['instansi_terpetakan']} instansi cocok dengan master."
                .($hasil['peringatan'] ? ' '.count($hasil['peringatan']).' baris perlu diperiksa.' : ''))
            ->with('importErrors', array_slice($hasil['peringatan'], 0, 100));
    }

    public function export()
    {
        $kolom = [
            'instansi_nama' => 'Instansi', 'jabatan_nama' => 'Jabatan', 'jenis_instansi' => 'Jenis instansi', 'pokja' => 'Pokja', 'wilayah_kerja' => 'Wilayah kerja',
            'status_rekom' => 'Status rekomendasi', 'jenis_rekom' => 'Jenis rekomendasi', 'nomor_rekom' => 'Nomor surat rekom BKN', 'tanggal_rekom' => 'Tanggal surat rekom BKN',
            'nomor_pengembalian' => 'Nomor surat pengembalian', 'tanggal_pengembalian' => 'Tanggal surat pengembalian',
            'status_menpan' => 'Status MenPAN', 'nomor_menpan' => 'Nomor surat MenPAN', 'tanggal_menpan' => 'Tanggal surat MenPAN', 'penandatangan' => 'Penandatangan',
        ];
        foreach (['bezetting' => 'Bezetting', 'rekom' => 'Rekom BKN', 'penetapan' => 'Penetapan MenPAN'] as $blok => $label) {
            foreach (RekomJf::JENJANG as $i => $jenjang) {
                $kolom["{$blok}_{$i}"] = "{$label} {$jenjang}";
            }
            $kolom["{$blok}_total"] = "{$label} total";
        }
        $kolom['sesuai_bezetting'] = 'Ditetapkan sesuai bezetting';
        if (! $this->operator()) {
            $kolom['catatan'] = 'Catatan';
        }

        $rows = $this->query()->orderBy('id')->toBase()->get(array_keys($kolom))->map(fn ($r) => array_values((array) $r))->all();

        return Excel::download(new ArrayExport(array_values($kolom), $rows), 'rekomendasi-jf-masn.xlsx');
    }

    private function operator(): bool
    {
        return request()->user()->isScopedToInstansi();
    }

    private function query(): Builder
    {
        $kolom = ['jabatan' => 'jabatan_nama', 'jenis' => 'jenis_instansi', 'pokja' => 'pokja', 'status' => 'status_rekom', 'menpan' => 'status_menpan', 'tahun' => 'tahun_rekom'];
        $query = $this->scoped(RekomJf::query())->when(request('q'), fn ($q, $s) => $q->where('instansi_nama', 'like', "%{$s}%"));

        foreach ($kolom as $param => $nama) {
            $query->when(request($param), fn ($q, $v) => $q->where($nama, $v));
        }

        return $query;
    }
}
