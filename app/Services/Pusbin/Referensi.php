<?php

namespace App\Services\Pusbin;

use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;

/**
 * Memakai salinan referensi baku DSB di aplikasi ini (A5). Aplikasi tidak menambah butir sendiri: nilai lokal yang tidak cocok
 * dicatat di referensi_peta_lokal (status menunggu) lalu diusulkan ke DSB sebagai dataset `referensi-usulan`.
 *
 *   $kode = app(Referensi::class)->petakan('instansi', $teksInstansiLokal)?->kode;   // null = belum terpetakan
 */
class Referensi
{
    public function __construct(private Outbox $outbox) {}

    /** Sama dengan DSB: huruf kecil, spasi dirapatkan, dipangkas. */
    public static function normal(?string $teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) $teks)));
    }

    /** Cari butir: kode (tanpa beda besar/kecil) → nama → alias disetujui DSB. Butir aktif didahulukan. */
    public function cari(string $jenis, ?string $teks): ?ReferensiItem
    {
        $j = ReferensiJenis::kode($jenis);
        $normal = self::normal($teks);
        if (! $j || $normal === '') {
            return null;
        }
        $q = fn () => ReferensiItem::where('jenis_id', $j->id);
        $kodeAlias = ReferensiAlias::where('jenis_id', $j->id)->where('teks_normal', $normal)->value('kode');

        return $q()->whereRaw('LOWER(kode) = ?', [$normal])->first()
            ?? $q()->whereRaw('LOWER(nama) = ?', [$normal])->orderByDesc('aktif')->first()
            ?? ($kodeAlias ? $q()->where('kode', $kodeAlias)->first() : null);
    }

    /** Petakan nilai lokal; yang tidak cocok dicatat sebagai "menunggu" (jumlah kemunculan naik). */
    public function petakan(string $jenis, ?string $nilaiLokal): ?ReferensiItem
    {
        $normal = self::normal($nilaiLokal);
        $j = ReferensiJenis::kode($jenis);
        if (! $j || $normal === '') {
            return null;
        }
        $peta = ReferensiPetaLokal::where('jenis_id', $j->id)->where('nilai_normal', $normal)->first();
        if ($peta?->status === 'terpetakan' && $peta->referensi_item_id) {
            return $peta->item;
        }
        $item = $this->cari($jenis, $nilaiLokal);
        if ($peta) {
            $peta->forceFill($item ? ['status' => 'terpetakan', 'referensi_item_id' => $item->id] : ['jumlah_kemunculan' => $peta->jumlah_kemunculan + 1])->save();
        } else {
            ReferensiPetaLokal::create([
                'jenis_id' => $j->id, 'nilai_lokal' => mb_substr(trim((string) $nilaiLokal), 0, 255), 'nilai_normal' => mb_substr($normal, 0, 255),
                'referensi_item_id' => $item?->id, 'status' => $item ? 'terpetakan' : 'menunggu',
            ]);
        }

        return $item;
    }

    /** Coba petakan ulang semua nilai yang belum terpetakan (dipanggil setelah sinkron referensi). @return int jumlah yang kini terpetakan */
    public function petakanUlang(): int
    {
        $n = 0;
        ReferensiPetaLokal::with('jenis')->whereIn('status', ['menunggu', 'diusulkan'])->orderBy('id')->each(function (ReferensiPetaLokal $p) use (&$n) {
            if ($item = $this->cari($p->jenis->kode, $p->nilai_lokal)) {
                $p->forceFill(['status' => 'terpetakan', 'referensi_item_id' => $item->id])->save();
                $n++;
            }
        });

        return $n;
    }

    /** Kirim nilai "menunggu" ke DSB sebagai usulan alias (outbox, dataset referensi-usulan). @return int jumlah diusulkan */
    public function usulkan(string $aplikasi, ?string $konteks = null): int
    {
        $menunggu = ReferensiPetaLokal::with('jenis')->where('status', 'menunggu')->orderBy('id')->get();
        if ($menunggu->isEmpty()) {
            return 0;
        }
        $items = $menunggu->map(fn ($p) => array_filter([
            'jenis' => $p->jenis->kode, 'teks' => $p->nilai_lokal, 'aplikasi' => $aplikasi, 'contoh_konteks' => $konteks,
        ], fn ($v) => $v !== null))->values()->all();
        $this->outbox->tambah('referensi-usulan', $items, 'usulan:'.sha1((string) json_encode($items)));
        ReferensiPetaLokal::whereIn('id', $menunggu->pluck('id'))->update(['status' => 'diusulkan', 'diusulkan_pada' => now()]);

        return $menunggu->count();
    }
}
