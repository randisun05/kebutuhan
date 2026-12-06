<?php

namespace App\Http\Controllers;

use App\Models\Instansi;
use App\Support\Referensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstansiController extends Controller
{
    public function index()
    {
        $datas = Instansi::query()
            ->when(request('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%")))
            ->when(request('jenis'), fn ($q, $j) => $q->where('jenis', $j))
            ->withCount('unitKerjas')
            ->orderBy('nama')
            ->paginate(15)->withQueryString();

        // jumlah JF menurut agregat Dashboard (semua unit); null = belum ada data untuk instansi itu
        $jf = DB::table('bezetting_unit_dashboard')->selectRaw('LOWER(instansi_siasn_id) as k, SUM(jumlah) as n')->groupBy('k')->pluck('n', 'k');
        $datas->getCollection()->transform(fn ($i) => $i->setAttribute('jf_dashboard', $i->siasn_instansi_id ? ($jf[mb_strtolower($i->siasn_instansi_id)] ?? null) : null));

        return inertia('Instansi/Index', [
            'datas' => $datas,
            'filters' => request()->only('q', 'jenis'),
            'jenisOptions' => Referensi::options(Referensi::JENIS_INSTANSI),
        ]);
    }

    public function create()
    {
        return inertia('Instansi/Form', ['data' => null, 'jenisOptions' => Referensi::options(Referensi::JENIS_INSTANSI), 'jalurOptions' => $this->jalurOptions(), 'siasnNama' => null]);
    }

    public function store(Request $request)
    {
        Instansi::create($this->validated($request));

        return redirect()->route('instansi.index')->with('success', 'Instansi berhasil ditambahkan.');
    }

    public function edit(Instansi $instansi)
    {
        return inertia('Instansi/Form', ['data' => $instansi, 'jenisOptions' => Referensi::options(Referensi::JENIS_INSTANSI), 'jalurOptions' => $this->jalurOptions(),
            'siasnNama' => ReferensiCariController::nama($instansi->siasn_instansi_id, 'instansi')]);
    }

    public function update(Request $request, Instansi $instansi)
    {
        $instansi->update($this->validated($request, $instansi));

        return redirect()->route('instansi.index')->with('success', 'Instansi berhasil diperbarui.');
    }

    public function destroy(Instansi $instansi)
    {
        if ($instansi->usulans()->exists()) {
            return back()->with('error', 'Instansi yang sudah memiliki usulan tidak dapat dihapus. Nonaktifkan saja.');
        }

        $instansi->delete();

        return back()->with('success', 'Instansi berhasil dihapus.');
    }

    private function validated(Request $request, ?Instansi $instansi = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('instansis')->ignore($instansi)],
            'siasn_instansi_id' => 'nullable|string|max:64',
            'siasn_satuan_kerja_id' => 'nullable|string|max:64',
            'nama' => 'required|string|max:255',
            'jenis' => ['required', Rule::in(array_keys(Referensi::JENIS_INSTANSI))],
            'provinsi' => 'nullable|string|max:255',
            'jalur_kebutuhan' => ['required', Rule::in(array_keys(Instansi::JALUR_KEBUTUHAN))],
            'kebutuhan_perlu_persetujuan' => 'boolean',
            'alamat' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);
        if (! ReferensiCariController::boleh($data['siasn_instansi_id'] ?? null, $instansi?->siasn_instansi_id, 'instansi')) {
            throw ValidationException::withMessages(['siasn_instansi_id' => 'ID instansi tidak ada di referensi Dashboard. Pilih dari daftar.']);
        }

        return $data;
    }

    private function jalurOptions(): array
    {
        return collect(Instansi::JALUR_KEBUTUHAN)->map(fn ($label, $value) => compact('value', 'label'))->values()->all();
    }
}
