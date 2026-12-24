<?php

namespace App\Http\Controllers;

use App\Models\Instansi;
use App\Models\PadananUnitSiasn;
use App\Models\UnitKerja;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Padanan unit SIASN (agregat Dashboard, kunci instansi_siasn_id + unor_id) ke unit kerja KEB. Dibuat manual oleh admin/operator instansi;
 * kemiripan nama hanya usulan (tidak diterapkan otomatis). Unit yang belum dipadankan tampil "belum dipadankan", bukan nol.
 */
class PadananUnitController extends Controller
{
    public function index()
    {
        $instansi = ($id = $this->selectedInstansiId()) ? Instansi::where('is_active', true)->find($id) : null;
        if ($instansi) {
            $this->authorizeInstansi($instansi->id);
        }

        $unorList = [];
        $ringkas = null;
        $units = [];
        if ($instansi && filled($instansi->siasn_instansi_id)) {
            $kunci = mb_strtolower($instansi->siasn_instansi_id);
            $baris = DB::table('bezetting_unit_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [$kunci])->get();
            $padanan = PadananUnitSiasn::whereRaw('LOWER(instansi_siasn_id) = ?', [$kunci])->pluck('unit_kerja_id', 'unor_id');
            $units = UnitKerja::where('instansi_id', $instansi->id)->orderBy('nama')->get(['id', 'nama', 'kode']);
            $peta = $units->mapWithKeys(fn ($u) => [$this->normal($u->nama) => $u->id]);

            foreach ($baris->whereNotNull('unor_id')->groupBy('unor_id') as $unorId => $grup) {
                $nama = (string) $grup->first()->unor_nama;
                $uid = $padanan[$unorId] ?? null;
                $usulan = null;
                if (! $uid) {
                    $usulan = $peta[$this->normal($nama)] ?? $this->termirip($nama, $units);
                }
                $unorList[] = ['unor_id' => (string) $unorId, 'nama' => $nama, 'jumlah' => (int) $grup->sum('jumlah'), 'unit_kerja_id' => $uid, 'usulan' => $usulan];
            }
            usort($unorList, fn ($a, $b) => [$a['unit_kerja_id'] !== null, -$a['jumlah'], $a['nama']] <=> [$b['unit_kerja_id'] !== null, -$b['jumlah'], $b['nama']]);

            $belum = array_filter($unorList, fn ($r) => $r['unit_kerja_id'] === null);
            $ringkas = [
                'unit_dashboard' => count($unorList),
                'belum_dipadankan' => count($belum),
                'jumlah_belum' => array_sum(array_column($belum, 'jumlah')),
                'tanpa_unit_kerja' => (int) $baris->where('tanpa_unit_kerja', true)->sum('jumlah'),
                'disalin' => Waktu::iso($baris->max('disalin_pada')),
            ];
        }

        return inertia('PadananUnit/Index', [
            'instansiOptions' => $this->instansiOptions(),
            'instansi' => $instansi?->only('id', 'nama', 'siasn_instansi_id'),
            'unorList' => $unorList,
            'ringkas' => $ringkas,
            'unitOptions' => $units,
        ]);
    }

    public function simpan(Request $request)
    {
        $d = $request->validate([
            'instansi_id' => 'required|integer|exists:instansis,id',
            'unor_id' => 'required|string|max:64',
            'unit_kerja_id' => 'nullable|integer|exists:unit_kerjas,id',
        ]);
        $instansi = Instansi::findOrFail($d['instansi_id']);
        $this->authorizeInstansi($instansi->id);
        abort_if(blank($instansi->siasn_instansi_id), 422, 'Instansi belum punya ID SIASN.');

        $ada = DB::table('bezetting_unit_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($instansi->siasn_instansi_id)])->where('unor_id', $d['unor_id'])->exists();
        abort_unless($ada, 422, 'Unit SIASN itu tidak ada pada salinan Dashboard instansi ini.');

        $kunci = ['instansi_siasn_id' => $instansi->siasn_instansi_id, 'unor_id' => $d['unor_id']];
        $baris = PadananUnitSiasn::whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($instansi->siasn_instansi_id)])->where('unor_id', $d['unor_id'])->first();

        if (empty($d['unit_kerja_id'])) {
            $baris?->delete();

            return back()->with('success', 'Padanan dilepas; unit kembali "belum dipadankan".');
        }
        abort_unless(UnitKerja::where('id', $d['unit_kerja_id'])->where('instansi_id', $instansi->id)->exists(), 422, 'Unit kerja bukan milik instansi ini.');

        $baris ? $baris->update(['unit_kerja_id' => $d['unit_kerja_id'], 'dipadankan_oleh' => $request->user()->id])
            : PadananUnitSiasn::create($kunci + ['unit_kerja_id' => $d['unit_kerja_id'], 'dipadankan_oleh' => $request->user()->id]);

        return back()->with('success', 'Padanan unit disimpan.');
    }

    private function normal(?string $nama): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower((string) $nama)));
    }

    /** Usulan dari kemiripan nama (>= 85%); hanya saran, tidak diterapkan otomatis. */
    private function termirip(string $nama, $units): ?int
    {
        $terbaik = null;
        $skor = 0;
        foreach ($units as $u) {
            similar_text($this->normal($nama), $this->normal($u->nama), $persen);
            if ($persen >= 85 && $persen > $skor) {
                $skor = $persen;
                $terbaik = $u->id;
            }
        }

        return $terbaik;
    }
}
