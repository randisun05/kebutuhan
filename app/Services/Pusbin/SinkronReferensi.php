<?php

namespace App\Services\Pusbin;

use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin referensi baku dari DSB (DSB-02): GET /api/v1/referensi, /referensi/{jenis}, /referensi/{jenis}/alias.
 * Bertahap: meta.generated_at halaman pertama disimpan di referensi_jenis.disinkron_pada dan dipakai sebagai updated_since berikutnya.
 * Butir tidak pernah dihapus (DSB menonaktifkan); alias dengan aktif=false dihapus dari salinan.
 */
class SinkronReferensi
{
    public const MAKS_HALAMAN = 1000;

    public function __construct(private PusbinClient $client, private Referensi $referensi) {}

    /**
     * @param  list<string>|null  $hanya  kode jenis yang disinkron (null = semua)
     * @return array<string, array{butir:int, alias:int}>
     */
    public function jalankan(?array $hanya = null, bool $penuh = false): array
    {
        $daftar = (array) ($this->client->ambil('/api/v1/referensi')['data'] ?? []);
        $hasil = [];
        foreach ($daftar as $j) {
            if ($hanya !== null && ! in_array($j['kode'], $hanya, true)) {
                continue;
            }
            $jenis = ReferensiJenis::firstOrNew(['kode' => $j['kode']]);
            $jenis->fill(['nama' => $j['nama'], 'sumber' => $j['sumber'] ?? 'internal']);
            $sejak = $penuh ? null : $jenis->disinkron_pada;
            $jenis->save();

            [$butir, $tandaButir] = $this->tarik("/api/v1/referensi/{$jenis->kode}", $sejak, fn (array $baris) => $this->simpanButir($jenis, $baris));
            [$alias] = $this->tarik("/api/v1/referensi/{$jenis->kode}/alias", $sejak, fn (array $baris) => $this->simpanAlias($jenis, $baris));
            $jenis->forceFill(['versi_data' => (int) ($j['versi_data'] ?? 0), 'disinkron_pada' => $tandaButir])->save();
            $hasil[$jenis->kode] = ['butir' => $butir, 'alias' => $alias];
        }
        $this->referensi->petakanUlang();

        return $hasil;
    }

    /** @return array{0:int, 1:?Carbon} jumlah baris dan generated_at halaman pertama */
    private function tarik(string $path, ?Carbon $sejak, callable $simpan): array
    {
        $after = 0;
        $jumlah = 0;
        $tanda = null;
        for ($i = 0; $i < self::MAKS_HALAMAN; $i++) {
            $res = $this->client->ambil($path, array_filter(['updated_since' => $sejak?->toIso8601String(), 'after_id' => $after, 'limit' => 500], fn ($v) => $v !== null));
            $tanda ??= isset($res['meta']['generated_at']) ? self::waktu($res['meta']['generated_at']) : now();
            DB::transaction(fn () => array_map($simpan, (array) ($res['data'] ?? [])));
            $jumlah += count($res['data'] ?? []);
            $berikut = $res['meta']['next_after_id'] ?? null;
            if (! ($res['meta']['has_more'] ?? false) || $berikut === null || (int) $berikut <= $after) {
                break;                                                    // selesai, atau kursor tidak maju (pengaman)
            }
            $after = (int) $berikut;
        }

        return [$jumlah, $tanda];
    }

    /** Waktu ISO dari DSB diubah ke zona waktu aplikasi sebelum disimpan (kolom timestamp tidak menyimpan zona). */
    private static function waktu(string $iso): Carbon
    {
        return Carbon::parse($iso)->setTimezone(config('app.timezone'));
    }

    private function simpanButir(ReferensiJenis $jenis, array $b): void
    {
        ReferensiItem::updateOrCreate(['jenis_id' => $jenis->id, 'kode' => (string) $b['kode']], [
            'nama' => (string) $b['nama'], 'aktif' => (bool) ($b['aktif'] ?? true),
            'induk_kode' => $b['induk_kode'] ?? null, 'diganti_oleh_kode' => $b['diganti_oleh_kode'] ?? null,
            'atribut' => (array) ($b['atribut'] ?? []),
            'diperbarui_pusat_pada' => isset($b['updated_at']) ? self::waktu($b['updated_at']) : null,
        ]);
    }

    private function simpanAlias(ReferensiJenis $jenis, array $a): void
    {
        $normal = $a['teks_normal'] ?? Referensi::normal($a['teks_asli'] ?? '');
        if (! ($a['aktif'] ?? true) || empty($a['kode'])) {
            ReferensiAlias::where('jenis_id', $jenis->id)->where('teks_normal', $normal)->delete();

            return;
        }
        ReferensiAlias::updateOrCreate(['jenis_id' => $jenis->id, 'teks_normal' => $normal], ['kode' => (string) $a['kode']]);
    }
}
