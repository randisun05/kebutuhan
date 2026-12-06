<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Referensi instansi BKN (instansiKerjaId), dipetakan opsional ke instansi aplikasi. */
class RefInstansiBkn extends Model
{
    protected $table = 'ref_instansi_bkn';

    protected $guarded = [];

    /** Normalisasi nama untuk mencocokkan referensi BKN dengan master instansi. */
    public static function normalisasiNama(?string $nama): string
    {
        $nama = strtolower(str_replace(['Kab.', 'Kabupaten'], 'kabupaten', (string) $nama));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $nama));
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    /**
     * Petakan referensi instansi BKN ke master instansi aplikasi: lewat siasn_instansi_id, lalu lewat nama ternormalisasi.
     * Tidak membuat instansi baru.
     *
     * @return array{terpetakan: int, belum: int}
     */
    public static function petakanKeInstansi(): array
    {
        $bySiasn = Instansi::whereNotNull('siasn_instansi_id')->pluck('id', 'siasn_instansi_id');
        $byNama = Instansi::get(['id', 'nama'])->mapWithKeys(fn ($i) => [self::normalisasiNama($i->nama) => $i->id]);

        $terpetakan = 0;
        foreach (self::all() as $ref) {
            $id = $bySiasn[$ref->siasn_id] ?? $byNama[self::normalisasiNama($ref->nama)] ?? null;
            if ($id !== $ref->instansi_id) {
                $ref->update(['instansi_id' => $id]);
            }
            $id && $terpetakan++;
        }

        return ['terpetakan' => $terpetakan, 'belum' => self::count() - $terpetakan];
    }
}
