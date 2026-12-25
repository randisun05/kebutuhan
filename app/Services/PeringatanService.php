<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\UsulanStatus;
use App\Models\Peringatan;
use App\Models\User;
use App\Models\Usulan;
use App\Notifications\RingkasanPeringatan;
use App\Services\Dashboard\BandingInstansiService;
use App\Support\MenuUmum;
use App\Support\Waktu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Sistem peringatan dini. Setiap aturan menghasilkan daftar temuan; temuan disimpan
 * (upsert per kunci objek), dan peringatan yang kondisinya sudah hilang otomatis ditandai selesai.
 */
class PeringatanService
{
    public const ATURAN = [
        'jabatan_kosong' => 'Jabatan dibutuhkan tetapi kosong',
        'kekurangan_kritis' => 'Pemenuhan pegawai unit sangat rendah',
        'unit_gemuk' => 'Unit kelebihan pegawai (gemuk)',
        'abk_kedaluwarsa' => 'ABK belum ada / kedaluwarsa',
        'usulan_tertahan' => 'Usulan tertahan di satu tahap',
        'formasi_belum_terisi' => 'Formasi ditetapkan belum terisi',
        'jf_kurang_dashboard' => 'Bezetting JF Dashboard di bawah kebutuhan instansi',
    ];

    /** Aturan yang tetap berlaku bila menu semua pegawai disembunyikan. */
    private const ATURAN_JF = ['jf_kurang_dashboard'];

    public function __construct(private MonitoringService $monitoring) {}

    /** @return array<string, string> aturan yang dijalankan dan ditampilkan saat ini */
    public static function aturanAktif(): array
    {
        return MenuUmum::tampil() ? self::ATURAN : array_intersect_key(self::ATURAN, array_flip(self::ATURAN_JF));
    }

    /**
     * Jalankan semua aturan. Mengembalikan jumlah peringatan baru, aktif, dan yang selesai.
     */
    public function deteksi(bool $kirimNotifikasi = true): array
    {
        $cfg = config('simonkeb.peringatan');
        $aktif = array_keys(self::aturanAktif());
        $umum = MenuUmum::tampil();
        $temuan = $umum ? collect()
            ->merge($this->jabatanKosong())
            ->merge($this->unitTidakSeimbang($cfg))
            ->merge($this->abkKedaluwarsa($cfg))
            ->merge($this->usulanTertahan($cfg))
            ->merge($this->formasiBelumTerisi($cfg)) : collect();
        $temuan = $temuan->merge($this->jfKurangDashboard());

        $now = now();
        $baru = collect();

        DB::transaction(function () use ($temuan, $now, $baru, $aktif) {
            foreach ($temuan as $t) {
                $p = Peringatan::firstOrNew(['kunci' => $t['kunci']]);
                $isBaru = ! $p->exists || $p->status === 'selesai';
                $p->fill($t + [
                    'terakhir_terdeteksi_at' => $now,
                    'pertama_terdeteksi_at' => $isBaru ? $now : $p->pertama_terdeteksi_at,
                    'status' => $isBaru ? 'aktif' : $p->status,
                    'selesai_at' => null,
                ]);
                if ($isBaru) {
                    $p->catatan_tindak_lanjut = null;
                    $p->ditangani_oleh = null;
                }
                $p->save();
                if ($isBaru) {
                    $baru->push($p);
                }
            }

            // kondisi yang sudah tidak terdeteksi dianggap selesai; aturan yang sedang disembunyikan tidak disentuh
            Peringatan::whereIn('status', ['aktif', 'ditindaklanjuti'])->whereIn('kode', $aktif)
                ->whereNotIn('kunci', $temuan->pluck('kunci'))
                ->update(['status' => 'selesai', 'selesai_at' => $now]);
        });

        if ($kirimNotifikasi) {
            $this->beritahu($baru->whereIn('tingkat', ['kritis', 'tinggi']));
        }

        return [
            'baru' => $baru->count(),
            'aktif' => Peringatan::whereIn('status', ['aktif', 'ditindaklanjuti'])->whereIn('kode', $aktif)->count(),
            'selesai' => Peringatan::where('status', 'selesai')->where('selesai_at', $now)->count(),
        ];
    }

    private function jabatanKosong(): Collection
    {
        return $this->monitoring->positions(['status' => 'kosong'], 5000)->map(fn ($p) => [
            'kode' => 'jabatan_kosong',
            'tingkat' => in_array($p['jenis'], ['jpt_utama', 'jpt_madya', 'jpt_pratama', 'administrator', 'pengawas'], true) ? 'tinggi' : 'sedang',
            'instansi_id' => $p['instansi_id'], 'unit_kerja_id' => $p['unit_kerja_id'], 'jabatan_id' => $p['jabatan_id'],
            'kunci' => "jabatan_kosong:{$p['unit_kerja_id']}:{$p['jabatan_id']}",
            'judul' => "{$p['jabatan_nama']} kosong",
            'pesan' => "{$p['unit_nama']} ({$p['instansi_nama']}) membutuhkan {$p['kebutuhan']} {$p['jabatan_nama']} tetapi belum ada pegawai.",
            'data' => ['kebutuhan' => $p['kebutuhan'], 'formasi' => $p['formasi']],
            'url' => "/monitoring/unit/{$p['unit_kerja_id']}",
        ]);
    }

    /** Unit dengan pemenuhan sangat rendah atau terlalu gemuk (angka unit sendiri). */
    private function unitTidakSeimbang(array $cfg): Collection
    {
        $rows = $this->monitoring->positionsQuery()
            ->where('p.eks_ada', 1) // unit tanpa data existing (belum dipadankan) tidak dinilai
            ->join('unit_kerjas as uk', 'uk.id', '=', 'p.unit_kerja_id')
            ->join('instansis as i', 'i.id', '=', 'p.instansi_id')
            ->groupBy('p.unit_kerja_id', 'p.instansi_id', 'uk.nama', 'i.nama')
            ->selectRaw('p.unit_kerja_id, p.instansi_id, uk.nama as unit_nama, i.nama as instansi_nama, SUM(p.kebutuhan) as kebutuhan, SUM(p.existing) as existing')
            ->havingRaw('SUM(p.kebutuhan) > 0')
            ->get();

        return $rows->map(function ($r) use ($cfg) {
            $persen = round($r->existing / $r->kebutuhan * 100, 1);

            if ($persen < $cfg['kritis_persen']) {
                return [
                    'kode' => 'kekurangan_kritis', 'tingkat' => 'kritis',
                    'instansi_id' => $r->instansi_id, 'unit_kerja_id' => $r->unit_kerja_id, 'jabatan_id' => null,
                    'kunci' => "kekurangan_kritis:{$r->unit_kerja_id}",
                    'judul' => "Pemenuhan {$r->unit_nama} hanya {$persen}%",
                    'pesan' => "Existing {$r->existing} dari kebutuhan {$r->kebutuhan} ({$r->instansi_nama}).",
                    'data' => ['persen' => $persen, 'kebutuhan' => (int) $r->kebutuhan, 'existing' => (int) $r->existing],
                    'url' => "/monitoring/unit/{$r->unit_kerja_id}",
                ];
            }
            if ($persen > $cfg['gemuk_persen']) {
                return [
                    'kode' => 'unit_gemuk', 'tingkat' => 'sedang',
                    'instansi_id' => $r->instansi_id, 'unit_kerja_id' => $r->unit_kerja_id, 'jabatan_id' => null,
                    'kunci' => "unit_gemuk:{$r->unit_kerja_id}",
                    'judul' => "{$r->unit_nama} gemuk ({$persen}%)",
                    'pesan' => "Existing {$r->existing} melebihi kebutuhan {$r->kebutuhan} ({$r->instansi_nama}). Pertimbangkan redistribusi.",
                    'data' => ['persen' => $persen, 'kebutuhan' => (int) $r->kebutuhan, 'existing' => (int) $r->existing],
                    'url' => "/redistribusi?instansi_id={$r->instansi_id}",
                ];
            }

            return null;
        })->filter()->values();
    }

    /** Per instansi: jabatan berpegawai yang belum punya ABK final atau ABK-nya terlalu lama. */
    private function abkKedaluwarsa(array $cfg): Collection
    {
        $minTahun = (int) Waktu::kini()->format('Y') - $cfg['abk_maks_umur_tahun'];

        // posisi berpegawai beserta tahun ABK final terbarunya
        $abkTahun = DB::table('anjab_abks')->where('status', 'final')->groupBy('unit_kerja_id', 'jabatan_id')->selectRaw('unit_kerja_id, jabatan_id, MAX(tahun) as tahun');
        $manual = DB::table('instansis')->where('jalur_kebutuhan', 'manual')->pluck('id')->all();
        // existing dari agregat Dashboard lewat padanan unit; posisi tanpa data existing tidak dianggap berpegawai
        $tahun = $abkTahun->get()->keyBy(fn ($r) => $r->unit_kerja_id.'-'.$r->jabatan_id);
        $posisi = $this->monitoring->positions([], 100000)->filter(fn ($p) => $p['existing'] > 0 && ($p['eks_ada'] ?? 1) == 1 && ! in_array($p['instansi_id'], $manual, true))
            ->map(fn ($p) => (object) ['instansi_id' => $p['instansi_id'], 'tahun' => $tahun->get($p['unit_kerja_id'].'-'.$p['jabatan_id'])->tahun ?? null])->values();
        $nama = DB::table('instansis')->pluck('nama', 'id');

        $rows = $posisi->groupBy('instansi_id')->map(fn ($list, $id) => (object) [
            'instansi_id' => (int) $id,
            'nama' => $nama[$id] ?? '-',
            'tanpa_abk' => $list->whereNull('tahun')->count(),
            'lama' => $list->filter(fn ($r) => $r->tahun !== null && $r->tahun < $minTahun)->count(),
        ]);

        return $rows->filter(fn ($r) => $r->tanpa_abk + $r->lama > 0)->map(fn ($r) => [
            'kode' => 'abk_kedaluwarsa', 'tingkat' => 'rendah',
            'instansi_id' => $r->instansi_id, 'unit_kerja_id' => null, 'jabatan_id' => null,
            'kunci' => "abk_kedaluwarsa:{$r->instansi_id}",
            'judul' => ($r->tanpa_abk + $r->lama)." jabatan {$r->nama} tanpa ABK mutakhir",
            'pesan' => "{$r->tanpa_abk} jabatan berpegawai belum memiliki ABK final dan {$r->lama} jabatan memakai ABK sebelum {$minTahun}.",
            'data' => ['tanpa_abk' => (int) $r->tanpa_abk, 'lama' => (int) $r->lama],
            'url' => "/anjab?instansi_id={$r->instansi_id}",
        ])->values();
    }

    private function usulanTertahan(array $cfg): Collection
    {
        $proses = [UsulanStatus::Diajukan, UsulanStatus::VerifikasiBkn, UsulanStatus::PertimbanganTeknis, UsulanStatus::ValidasiKemenpan];

        return Usulan::with('instansi:id,nama')
            ->whereIn('status', array_merge($proses, [UsulanStatus::Dikembalikan]))
            ->withMax('logs as terakhir', 'created_at')
            ->get()
            ->map(function ($u) use ($cfg) {
                $hari = (int) Carbon::parse($u->terakhir ?? $u->updated_at)->diffInDays(now());
                $dikembalikan = $u->status === UsulanStatus::Dikembalikan;
                $batas = $dikembalikan ? $cfg['usulan_dikembalikan_hari'] : $cfg['usulan_tertahan_hari'];

                if ($hari < $batas) {
                    return null;
                }

                return [
                    'kode' => 'usulan_tertahan', 'tingkat' => $dikembalikan ? 'sedang' : 'tinggi',
                    'instansi_id' => $u->instansi_id, 'unit_kerja_id' => null, 'jabatan_id' => null,
                    'kunci' => "usulan_tertahan:{$u->id}:{$u->status->value}",
                    'judul' => "Usulan {$u->nomor} tertahan {$hari} hari",
                    'pesan' => "Status {$u->status->label()} sejak {$hari} hari ({$u->instansi?->nama}).",
                    'data' => ['hari' => $hari, 'status' => $u->status->value],
                    'url' => "/usulan/{$u->id}",
                ];
            })->filter()->values();
    }

    private function formasiBelumTerisi(array $cfg): Collection
    {
        return DB::table('usulan_details as d')
            ->join('usulans as u', 'u.id', '=', 'd.usulan_id')
            ->join('instansis as i', 'i.id', '=', 'u.instansi_id')
            ->where('u.status', UsulanStatus::Ditetapkan->value)
            ->where('u.ditetapkan_at', '<=', now()->subMonths($cfg['formasi_belum_terisi_bulan']))
            ->groupBy('u.id', 'u.nomor', 'u.instansi_id', 'i.nama')
            ->selectRaw('u.id, u.nomor, u.instansi_id, i.nama, SUM(CASE WHEN COALESCE(d.jumlah_ditetapkan,0) > d.jumlah_terisi THEN COALESCE(d.jumlah_ditetapkan,0) - d.jumlah_terisi ELSE 0 END) as sisa')
            ->get()
            ->filter(fn ($r) => $r->sisa > 0)
            ->map(fn ($r) => [
                'kode' => 'formasi_belum_terisi', 'tingkat' => 'sedang',
                'instansi_id' => $r->instansi_id, 'unit_kerja_id' => null, 'jabatan_id' => null,
                'kunci' => "formasi_belum_terisi:{$r->id}",
                'judul' => "{$r->sisa} formasi {$r->nama} belum terisi",
                'pesan' => "Formasi usulan {$r->nomor} telah ditetapkan lebih dari {$cfg['formasi_belum_terisi_bulan']} bulan tetapi belum terisi seluruhnya.",
                'data' => ['sisa' => (int) $r->sisa],
                'url' => '/formasi?status=belum',
            ])->values();
    }

    /** Tingkat instansi: kebutuhan (rekomendasi) melampaui bezetting Dashboard yang PASTI (sel disamarkan tidak dihitung sebagai kekurangan). */
    private function jfKurangDashboard(): Collection
    {
        return app(BandingInstansiService::class)->semua()->filter(fn ($r) => $r['ringkas']['kurang'] > 0)->map(fn ($r) => [
            'kode' => 'jf_kurang_dashboard', 'tingkat' => 'sedang',
            'instansi_id' => $r['instansi']->id, 'unit_kerja_id' => null, 'jabatan_id' => null,
            'kunci' => "jf_kurang_dashboard:{$r['instansi']->id}",
            'judul' => "{$r['ringkas']['kurang']} jabatan/jenjang JF {$r['instansi']->nama} di bawah kebutuhan",
            'pesan' => "Menurut bezetting agregat Dashboard, kekurangan pasti minimal {$r['ringkas']['kekurangan']} orang pada {$r['ringkas']['kurang']} jabatan/jenjang (tingkat instansi). Sel disamarkan tidak dihitung.",
            'data' => ['kurang' => $r['ringkas']['kurang'], 'kekurangan' => $r['ringkas']['kekurangan'], 'belum_pasti' => $r['ringkas']['belum_pasti']],
            'url' => '/posisi-instansi/'.mb_strtolower($r['instansi']->siasn_instansi_id),
        ])->values();
    }

    /** Ringkasan peringatan penting baru ke admin dan operator instansi terkait. */
    private function beritahu(Collection $baru): void
    {
        if ($baru->isEmpty()) {
            return;
        }

        $admins = User::where('role', Role::Admin)->where('is_active', true)->get();
        Notification::send($admins, new RingkasanPeringatan($baru->count(), $baru->take(5)->pluck('judul')->all()));

        foreach ($baru->groupBy('instansi_id') as $instansiId => $list) {
            if (! $instansiId) {
                continue;
            }
            $operators = User::where('role', Role::OperatorInstansi)->where('instansi_id', $instansiId)->where('is_active', true)->get();
            Notification::send($operators, new RingkasanPeringatan($list->count(), $list->take(5)->pluck('judul')->all()));
        }
    }
}
