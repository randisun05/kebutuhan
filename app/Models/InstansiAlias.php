<?php

namespace App\Models;

use App\Integrasi\PenarikanInstansi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Nama instansi sebagaimana tertulis di sumber data. Beberapa alias dapat menuju satu referensi instansi BKN,
 * sehingga instansi yang berganti nama atau ditulis berbeda tidak memutus data.
 */
class InstansiAlias extends Model
{
    use LogsActivity;

    protected $table = 'instansi_alias';

    protected $guarded = [];

    /** Kode baku instansi (INSTANSI_ID tabref = referensi `instansi` Dashboard) mengikuti referensi instansi BKN yang dipetakan. */
    protected static function booted(): void
    {
        static::saving(function (self $alias) {
            if ($alias->isDirty('ref_instansi_id') || ($alias->ref_instansi_id && blank($alias->instansi_siasn_id))) {
                $alias->instansi_siasn_id = $alias->ref_instansi_id ? RefInstansiBkn::whereKey($alias->ref_instansi_id)->value('siasn_id') : null;
            }
        });
        static::updated(function (self $alias) {
            if ($alias->wasChanged('instansi_siasn_id')) {
                self::tandaiKodeBerubah([$alias->getPrevious()['instansi_siasn_id'] ?? null, $alias->instansi_siasn_id], [$alias->id]);
            }
        });
    }

    /**
     * Kode instansi sebuah alias berubah: rekomendasi milik alias itu dan milik instansi lama/baru disentuh (versi kiriman naik), dan
     * kursor kebutuhan-jf dikosongkan agar angka gabungan yang ikut berubah disusun ulang. Data yang tidak lagi dihasilkan alias mana pun ditarik dari Dashboard. Tidak mengubah angka kebutuhan.
     *
     * @param  array<int, string|null>  $kode
     * @param  array<int, int>  $aliasIds
     */
    public static function tandaiKodeBerubah(array $kode, array $aliasIds): void
    {
        $kode = array_values(array_unique(array_map('mb_strtolower', array_filter($kode))));
        $alias = DB::table('instansi_alias')->whereIn('id', $aliasIds)->orWhereIn(DB::raw('LOWER(instansi_siasn_id)'), $kode)->select('id');
        if (DB::table('rekomendasi_jf')->whereIn('alias_id', $alias)->update(['updated_at' => now()])) {
            DB::table('integrasi_dataset')->where('kode', 'kebutuhan-jf')->update(['kursor' => null]);
        }
        foreach ($kode as $k) {
            rescue(fn () => app(PenarikanInstansi::class)->tarik($k));     // gagal mencatat tidak menggagalkan perubahan alias (masuk log)
        }
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'ref_instansi_id', 'instansi_siasn_id', 'jenis_instansi'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('master');
    }

    public static function normalisasi(?string $nama): string
    {
        return RefInstansiBkn::normalisasiNama($nama);
    }

    public function refInstansi(): BelongsTo
    {
        return $this->belongsTo(RefInstansiBkn::class, 'ref_instansi_id');
    }

    public function rekomendasis(): HasMany
    {
        return $this->hasMany(RekomendasiJf::class, 'alias_id');
    }
}
