<?php

namespace App\Http\Controllers;

use App\Services\Referensi\TautanReferensiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pencarian butir referensi baku (salinan Dashboard) untuk pilihan ID SIASN di form Instansi dan Jabatan. Admin saja. */
class ReferensiCariController extends Controller
{
    /** Jenis yang boleh dicari => kode jenis referensi. */
    public const JENIS = ['instansi' => 'instansi', 'jabatan' => 'jabatan-fungsional'];

    public function __invoke(Request $request)
    {
        $d = $request->validate(['jenis' => ['required', 'in:'.implode(',', array_keys(self::JENIS))], 'q' => ['nullable', 'string', 'max:100']]);
        $jenisId = DB::table('referensi_jenis')->where('kode', self::JENIS[$d['jenis']])->value('id');
        $q = mb_strtolower(trim($d['q'] ?? ''));

        $hasil = $jenisId ? DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->whereRaw('LOWER(nama) LIKE ?', ['%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%'])->orWhereRaw('LOWER(kode) = ?', [$q])))
            ->orderBy('nama')->limit(30)->get(['kode', 'nama']) : collect();

        return response()->json(['disinkron' => (bool) $jenisId, 'data' => $hasil]);
    }

    /** Nama butir untuk kode yang sedang tersimpan (ditampilkan di form). */
    public static function nama(?string $kode, string $jenis): ?string
    {
        if (blank($kode)) {
            return null;
        }
        $jenisId = DB::table('referensi_jenis')->where('kode', self::JENIS[$jenis])->value('id');

        return $jenisId ? DB::table('referensi_item')->where('jenis_id', $jenisId)->whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)])->value('nama') : null;
    }

    /** True bila kode boleh disimpan: tidak berubah, kosong, referensi belum disalin (tak bisa diperiksa), atau dikenal. */
    public static function boleh(?string $baru, ?string $lama, string $jenis): bool
    {
        if (blank($baru) || $baru === $lama) {
            return true;
        }

        return app(TautanReferensiService::class)->dikenal($baru, self::JENIS[$jenis]) !== false;
    }
}
