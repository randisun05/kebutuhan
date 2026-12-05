<?php

namespace App\Http\Controllers;

use App\Models\Instansi;
use App\Services\Dashboard\DaftarJfService;
use Illuminate\Support\Facades\DB;

/**
 * Layar "Daftar pegawai JF MASN" per instansi: baca-tembus ke Dashboard, tanpa salinan di KEB.
 * Operator instansi hanya instansinya sendiri; admin boleh semua. Setiap pembukaan dicatat di audit (siapa dan instansi, tanpa isi).
 */
class DaftarPegawaiJfController extends Controller
{
    public function __invoke(DaftarJfService $layanan)
    {
        $instansiId = $this->selectedInstansiId();
        $instansi = $instansiId ? Instansi::where('is_active', true)->find($instansiId) : null;
        if ($instansi) {
            $this->authorizeInstansi($instansi->id);
        }
        $jabatan = request('jabatan') ?: null;
        $jenjang = request('jenjang') ?: null;
        $after = max(0, request()->integer('after'));

        $hasil = ['status' => 'pilih', 'pesan' => 'Pilih instansi.', 'data' => [], 'berikut' => null];
        if ($instansi) {
            $hasil = $layanan->halaman($instansi, $jabatan, $jenjang, $after);
            // audit akses: siapa dan instansi mana saja; tanpa NIP, nama, maupun nilai filter
            activity('akses-data')->causedBy(request()->user())->performedOn($instansi)->withProperties(['instansi_id' => $instansi->id, 'halaman' => $after ? 'lanjutan' : 'awal'])->log('membuka daftar pegawai JF dari Dashboard');
        }

        return inertia('Pegawai/DaftarJf', [
            'instansiOptions' => $this->instansiOptions(),
            'filters' => ['instansi_id' => $instansi?->id, 'jabatan' => $jabatan, 'jenjang' => $jenjang],
            'jenjangOptions' => DB::table('jf_jenjang')->whereNotNull('jenjang_kode')->orderBy('urutan')->get(['jenjang_kode as kode', 'nama']),
            'jabatanOptions' => $instansi ? $this->jabatanOptions($instansi) : [],
            'hasil' => $hasil,
            'after' => $after,
        ]);
    }

    /** Jabatan JF instansi ini menurut salinan agregat bezetting (nama dari referensi); hanya pilihan filter. */
    private function jabatanOptions(Instansi $instansi): array
    {
        if (blank($instansi->siasn_instansi_id)) {
            return [];
        }
        $jenisId = DB::table('referensi_jenis')->where('kode', 'jabatan-fungsional')->value('id');
        $kode = DB::table('bezetting_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($instansi->siasn_instansi_id)])
            ->whereNotNull('jabatan_siasn_id')->distinct()->pluck('jabatan_siasn_id');
        if ($kode->isEmpty() || ! $jenisId) {
            return [];
        }

        return DB::table('referensi_item')->where('jenis_id', $jenisId)->whereIn('kode', $kode)->orderBy('nama')->get(['kode', 'nama'])->all();
    }
}
