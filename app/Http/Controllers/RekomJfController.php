<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Exports\ArrayExport;
use App\Models\RekomJf;
use App\Services\RekomJfImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

/**
 * Rekomendasi JF MASN: bezetting, rekomendasi BKN, dan penetapan MenPAN per instansi × jabatan.
 * Admin dan verifikator BKN mengisi semuanya (form atau impor Excel), validator KemenPANRB hanya bagian penetapan.
 */
class RekomJfController extends Controller
{
    private const FILTER = ['q', 'jabatan', 'jenis', 'pokja', 'status', 'menpan', 'tahun', 'sumber'];

    public function index()
    {
        $ringkasan = $this->query()->toBase()->selectRaw('COUNT(*) as baris, COUNT(DISTINCT instansi_nama) as instansi,
            COALESCE(SUM(bezetting_total), 0) as bezetting, COALESCE(SUM(rekom_total), 0) as rekom, COALESCE(SUM(penetapan_total), 0) as penetapan,
            COUNT(rekom_total) as baris_rekom, COUNT(penetapan_total) as baris_penetapan')->first();

        $datas = $this->query()->orderBy('instansi_nama')->orderBy('jabatan_nama')->paginate(25)->withQueryString();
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
            'statusLabel' => RekomJf::STATUS_REKOM,
            'diimpor' => RekomJf::query()->whereNotNull('diimpor_at')->latest('diimpor_at')->first(['diimpor_at'])?->diimpor_at,
            'adaData' => RekomJf::query()->exists(),
            'canManage' => $this->pengelola(),
            'canEdit' => $this->pengelola() || $this->validator(),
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

        activity('rekom_jf')->log("Impor rekomendasi JF MASN: {$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui");

        $pesan = "{$hasil['baru']} baris ditambahkan, {$hasil['diperbarui']} diperbarui, {$hasil['tetap']} tidak berubah."
            .($hasil['manual'] ? " {$hasil['manual']} baris yang pernah diubah manual tidak ditimpa." : '')
            .($hasil['peringatan'] ? ' '.count($hasil['peringatan']).' catatan perlu diperiksa.' : '');

        return redirect()->route('rekom-jf.index')
            ->with($hasil['peringatan'] ? 'warning' : 'success', $pesan)
            ->with('importErrors', array_slice($hasil['peringatan'], 0, 100));
    }

    public function template()
    {
        $contoh = [
            'instansi' => 'Pemerintah Kab. Contoh', 'jabatan' => RekomJf::JABATAN[0], 'jenis_instansi' => 'KAB', 'pokja' => 'POKJA 1',
            'status_rekom' => 'Selesai', 'jenis_rekom' => 'Rekom baru', 'nomor_rekom' => '123/B-BJ.01.01/SD/C/2026', 'tanggal_rekom' => '05/01/2026',
            'bezetting_pertama' => 2, 'bezetting_muda' => 3, 'bezetting_madya' => 1, 'bezetting_utama' => 0,
            'rekom_pertama' => 8, 'rekom_muda' => 6, 'rekom_madya' => 3, 'rekom_utama' => 0,
        ];
        $kolom = RekomJfImporter::kolomTemplate();

        return Excel::download(new ArrayExport($kolom, [array_map(fn ($k) => $contoh[$k] ?? '', $kolom)]), 'template-rekomendasi-jf-masn.xlsx');
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(RekomJf $rekomJf)
    {
        return $this->form($rekomJf);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        RekomJf::create($data + ['diubah_manual_at' => now()]);

        return redirect()->route('rekom-jf.index', ['q' => $data['instansi_nama']])->with('success', 'Data rekomendasi ditambahkan.');
    }

    public function update(Request $request, RekomJf $rekomJf)
    {
        $rekomJf->fill($this->validated($request, $rekomJf));
        // membuka lalu menyimpan tanpa perubahan tidak mengunci baris dari impor
        if ($rekomJf->isDirty()) {
            $rekomJf->fill(['diubah_manual_at' => now()])->save();
        }

        return redirect()->route('rekom-jf.index', ['q' => $rekomJf->instansi_nama])->with('success', 'Data rekomendasi disimpan.');
    }

    public function destroy(RekomJf $rekomJf)
    {
        $rekomJf->delete();

        return back()->with('success', 'Data rekomendasi dihapus.');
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

        $rows = $this->query()->orderBy('instansi_nama')->orderBy('jabatan_nama')->toBase()->get(array_keys($kolom))->map(fn ($r) => array_values((array) $r))->all();

        return Excel::download(new ArrayExport(array_values($kolom), $rows), 'rekomendasi-jf-masn.xlsx');
    }

    private function form(?RekomJf $data)
    {
        return inertia('RekomJf/Form', [
            'data' => $data,
            'hanyaPenetapan' => ! $this->pengelola(),
            'instansiOptions' => RekomJf::query()->toBase()->groupBy('instansi_nama')->orderBy('instansi_nama')
                ->selectRaw('instansi_nama as nama, MAX(jenis_instansi) as jenis, MAX(pokja) as pokja, MAX(wilayah_kerja) as wilayah')->get()
                ->concat($this->instansiOptions()->map(fn ($i) => ['nama' => $i->nama, 'jenis' => null, 'pokja' => null, 'wilayah' => null]))
                ->unique(fn ($i) => RekomJf::kunciInstansi(((array) $i)['nama']))->values(),
            'jabatanOptions' => collect(RekomJf::JABATAN)->merge(RekomJf::query()->distinct()->pluck('jabatan_nama'))->unique()->values(),
            'jenisOptions' => RekomJf::JENIS_INSTANSI,
            'statusOptions' => RekomJf::STATUS_REKOM,
            'jenisRekomOptions' => RekomJf::JENIS_REKOM,
            'jenjang' => RekomJf::JENJANG,
        ]);
    }

    /** Validasi sesuai peran, ditambah kolom turunan. Validator KemenPANRB hanya dapat mengirim bagian penetapan. */
    private function validated(Request $request, ?RekomJf $lama = null): array
    {
        $jenjang = fn (string $blok) => collect(RekomJf::JENJANG)->mapWithKeys(fn ($l, $j) => ["{$blok}_{$j}" => 'nullable|integer|min:0|max:100000'])->all();
        // satu surat per baris; hanya diperiksa bila diubah supaya tanggal lama yang tidak rapi tidak menghalangi perbaikan lain
        $tanggal = fn (string $kolom) => ['nullable', 'string', 'max:1000', function ($atribut, $nilai, $gagal) use ($lama, $kolom) {
            $salah = collect(preg_split('/\R/', trim($nilai)))->reject(fn ($b) => trim($b) === '' || RekomJf::tahun($b));
            if ($nilai !== $lama?->{$kolom} && $salah->isNotEmpty()) {
                $gagal('Setiap baris tanggal harus memuat tahun 4 digit, misalnya 05/01/2026.');
            }
        }];
        $adaPenetapan = collect(RekomJf::JENJANG)->contains(fn ($l, $j) => $request->filled("penetapan_{$j}"));

        $aturan = $jenjang('penetapan') + [
            'nomor_menpan' => [Rule::requiredIf($adaPenetapan), 'nullable', 'string', 'max:1000'],
            'tanggal_menpan' => $tanggal('tanggal_menpan'),
            'penandatangan' => 'nullable|string|max:1000',
        ];
        if ($this->pengelola()) {
            $aturan += $jenjang('bezetting') + $jenjang('rekom') + [
                'instansi_nama' => 'required|string|max:191',
                'jabatan_nama' => ['required', 'string', 'max:100', function ($atribut, $nilai, $gagal) use ($request, $lama) {
                    $kunci = RekomJf::kunci((string) $request->input('instansi_nama'), $nilai);
                    $ganda = RekomJf::query()->when($lama, fn ($q) => $q->whereKeyNot($lama->id))->get(['instansi_nama', 'jabatan_nama'])
                        ->contains(fn ($r) => RekomJf::kunci($r->instansi_nama, $r->jabatan_nama) === $kunci);
                    if ($ganda) {
                        $gagal('Instansi dan jabatan ini sudah ada. Ubah data yang ada, jangan tambah baru.');
                    }
                }],
                'jenis_instansi' => ['nullable', Rule::in(array_keys(RekomJf::JENIS_INSTANSI))],
                'pokja' => 'nullable|string|max:20',
                'wilayah_kerja' => 'nullable|string|max:100',
                'status_rekom' => ['required', Rule::in(array_keys(RekomJf::STATUS_REKOM))],
                'jenis_rekom' => ['nullable', Rule::in(RekomJf::JENIS_REKOM)],
                'nomor_rekom' => 'required_if:status_rekom,DONE|nullable|string|max:1000',
                'tanggal_rekom' => $tanggal('tanggal_rekom'),
                'nomor_pengembalian' => 'nullable|string|max:1000',
                'tanggal_pengembalian' => $tanggal('tanggal_pengembalian'),
                'sesuai_bezetting' => 'nullable|in:Ya,Tidak',
                'catatan' => 'nullable|string|max:2000',
            ];
        }

        $data = $request->validate($aturan, [
            'nomor_menpan.required' => 'Nomor surat MenPAN wajib diisi bila ada angka penetapan.',
            'nomor_rekom.required_if' => 'Nomor surat rekom BKN wajib diisi bila status Selesai.',
        ]);
        if (isset($data['instansi_nama'])) {
            $data['instansi_id'] = RekomJf::petaInstansi()[RekomJf::kunciInstansi($data['instansi_nama'])] ?? null;
        }

        return RekomJf::lengkapi($data, $lama?->getAttributes() ?? []);
    }

    private function pengelola(): bool
    {
        return request()->user()->hasRole(Role::Admin, Role::VerifikatorBkn);
    }

    private function validator(): bool
    {
        return request()->user()->hasRole(Role::ValidatorKemenpan);
    }

    private function operator(): bool
    {
        return request()->user()->isScopedToInstansi();
    }

    private function query(): Builder
    {
        $kolom = ['jabatan' => 'jabatan_nama', 'jenis' => 'jenis_instansi', 'pokja' => 'pokja', 'status' => 'status_rekom', 'menpan' => 'status_menpan', 'tahun' => 'tahun_rekom'];
        $query = $this->scoped(RekomJf::query())->when(request('q'), fn ($q, $s) => $q->where('instansi_nama', 'like', "%{$s}%"));

        $query->when(request('sumber') === 'manual', fn ($q) => $q->whereNotNull('diubah_manual_at'))
            ->when(request('sumber') === 'impor', fn ($q) => $q->whereNull('diubah_manual_at'));

        foreach ($kolom as $param => $nama) {
            $query->when(request($param), fn ($q, $v) => $q->where($nama, $v));
        }

        return $query;
    }
}
