<?php

namespace App\Services;

use App\Enums\UsulanStatus;
use App\Models\Peringatan;
use App\Models\UnitKerja;
use App\Services\Dashboard\RekapDashboardService;
use App\Support\Referensi;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;

/**
 * Pusat laporan. Setiap laporan menghasilkan struktur tabel yang sama
 * (judul, subjudul, kolom, baris, total) sehingga bisa ditampilkan, diekspor ke Excel, maupun PDF.
 */
class LaporanService
{
    public const JENIS = [
        'rekap_instansi' => 'Rekap kebutuhan vs existing per instansi',
        'rekap_unit' => 'Rekap kebutuhan vs existing per unit kerja',
        'rekap_jabatan' => 'Rekap kebutuhan per jabatan',
        'posisi_bermasalah' => 'Daftar jabatan kosong / kurang / gemuk',
        'usulan_penetapan' => 'Rekap usulan, penetapan, dan pengisian formasi',
        'pensiun' => 'Proyeksi pensiun JF menurut Dashboard (agregat)',
        'abk' => 'Rekap ABK dan efektivitas jabatan',
        'peringatan' => 'Peringatan dini terbuka',
        'sementara_vs_abk' => 'Perbandingan kebutuhan sementara dengan hasil ABK',
    ];

    public function __construct(private MonitoringService $monitoring) {}

    /**
     * @return array{judul:string, subjudul:string, kolom:array, baris:array, total:?array, angka:array}
     */
    public function buat(string $jenis, array $p): array
    {
        $filters = array_filter([
            'instansi_id' => $p['instansi_id'] ?? null,
            'jenis' => $p['jenis_jabatan'] ?? null,
            'unit_ids' => ! empty($p['unit_kerja_id']) ? UnitKerja::descendantIds((int) $p['unit_kerja_id']) : null,
        ]);
        $cakupan = ! empty($p['instansi_id']) ? DB::table('instansis')->where('id', $p['instansi_id'])->value('nama') : 'Semua instansi';
        $sub = $cakupan.' · per '.Waktu::kini()->translatedFormat('d F Y H:i');

        $hasil = match ($jenis) {
            'rekap_instansi' => $this->rekap(
                $this->monitoring->byInstansi($filters)->map(fn ($r) => ['nama' => $r['nama']] + $r), 'Instansi'),
            'rekap_unit' => $this->rekap(
                empty($p['instansi_id']) ? collect() : $this->monitoring->byUnit((int) $p['instansi_id'], $filters)
                    ->map(fn ($u) => ['nama' => str_repeat('— ', $u['depth']).$u['nama']] + $u['own']), 'Unit kerja'),
            'rekap_jabatan' => $this->rekap(
                $this->monitoring->byJabatan($filters)->map(fn ($r) => ['nama' => $r['jabatan_nama'].' ('.$r['jenis_label'].')'] + $r), 'Jabatan'),
            'posisi_bermasalah' => $this->posisiBermasalah($filters),
            'usulan_penetapan' => $this->usulan($p),
            'pensiun' => $this->pensiun($filters, (int) ($p['tahun'] ?? Referensi::HORIZON_PROYEKSI_TAHUN)),
            'abk' => $this->abk($p),
            'peringatan' => $this->peringatan($p),
            'sementara_vs_abk' => $this->sementaraVsAbk($filters),
        };

        return ['judul' => self::JENIS[$jenis], 'subjudul' => $sub] + $hasil;
    }

    private function rekap($rows, string $label): array
    {
        $kolom = [$label, 'Posisi', 'Kebutuhan', 'Existing', 'Selisih', 'Kurang', 'Lebih', 'Kosong', 'Formasi blm terisi', '% Pemenuhan'];
        $baris = $rows->map(fn ($r) => [$r['nama'], $r['jumlah_jabatan'], $r['kebutuhan'], $r['existing'], $r['selisih'], $r['kurang'], $r['lebih'],
            $r['jabatan_kosong'], $r['formasi'], $r['persentase']])->values()->all();

        $sum = fn ($i) => array_sum(array_column($baris, $i));
        $keb = $sum(2);

        return [
            'kolom' => $kolom,
            'baris' => $baris,
            'total' => ['Jumlah', $sum(1), $keb, $sum(3), $sum(3) - $keb, $sum(5), $sum(6), $sum(7), $sum(8), $keb ? round($sum(3) / $keb * 100, 1) : null],
            'angka' => ['kebutuhan' => $keb, 'existing' => $sum(3), 'kurang' => $sum(5), 'lebih' => $sum(6)],
        ];
    }

    private function posisiBermasalah(array $filters): array
    {
        $rows = $this->monitoring->positions($filters, 100000)->whereIn('status', ['kosong', 'kurang', 'lebih', 'tanpa_abk']);
        $label = ['kosong' => 'Kosong', 'kurang' => 'Kurang', 'lebih' => 'Lebih (gemuk)', 'tanpa_abk' => 'Belum ada ABK'];

        return [
            'kolom' => ['Instansi', 'Unit kerja', 'Jabatan', 'Kebutuhan', 'Existing', 'Selisih', 'Kondisi'],
            'baris' => $rows->sortBy('selisih')->map(fn ($r) => [$r['instansi_nama'], $r['unit_nama'], $r['jabatan_nama'], $r['kebutuhan'],
                $r['existing'], $r['selisih'], $label[$r['status']]])->values()->all(),
            'total' => null,
            'angka' => collect($label)->mapWithKeys(fn ($l, $k) => [$k => $rows->where('status', $k)->count()])->all(),
        ];
    }

    private function usulan(array $p): array
    {
        $rows = DB::table('usulans as u')
            ->join('instansis as i', 'i.id', '=', 'u.instansi_id')
            ->where('i.is_active', true)
            ->leftJoin('usulan_details as d', 'd.usulan_id', '=', 'u.id')
            ->leftJoin('penetapans as pt', 'pt.usulan_id', '=', 'u.id')
            ->when($p['instansi_id'] ?? null, fn ($q, $i) => $q->where('u.instansi_id', $i))
            ->when($p['tahun'] ?? null, fn ($q, $t) => $q->where('u.tahun', $t))
            ->groupBy('u.id', 'u.nomor', 'i.nama', 'u.tahun', 'u.jenis_asn', 'u.status', 'pt.nomor_sk')
            ->selectRaw('u.nomor, i.nama, u.tahun, u.jenis_asn, u.status, pt.nomor_sk,
                COALESCE(SUM(d.jumlah_usul),0) as usul, SUM(d.jumlah_rekomendasi) as rekomendasi,
                SUM(d.jumlah_ditetapkan) as ditetapkan, COALESCE(SUM(d.jumlah_terisi),0) as terisi')
            ->orderBy('i.nama')->orderByDesc('u.tahun')
            ->get();

        $baris = $rows->map(fn ($r) => [$r->nomor, $r->nama, $r->tahun, strtoupper($r->jenis_asn), UsulanStatus::from($r->status)->label(),
            (int) $r->usul, $r->rekomendasi, $r->ditetapkan, (int) $r->terisi, $r->nomor_sk])->all();

        return [
            'kolom' => ['Nomor', 'Instansi', 'Tahun', 'ASN', 'Status', 'Diusulkan', 'Rekomendasi BKN', 'Ditetapkan', 'Terisi', 'Nomor SK'],
            'baris' => $baris,
            'total' => ['Jumlah', '', '', '', '', array_sum(array_column($baris, 5)), array_sum(array_column($baris, 6)),
                array_sum(array_column($baris, 7)), array_sum(array_column($baris, 8)), ''],
            'angka' => ['usulan' => count($baris), 'diusulkan' => array_sum(array_column($baris, 5)), 'ditetapkan' => array_sum(array_column($baris, 7))],
        ];
    }

    /** Pensiun JF menurut Dashboard (agregat per instansi x jabatan x tahun; sel disamarkan ditandai minimal, bukan nol). */
    private function pensiun(array $filters, int $tahun): array
    {
        $instansis = DB::table('instansis')->where('is_active', true)
            ->when($filters['instansi_id'] ?? null, fn ($q, $x) => $q->where('id', $x))->orderBy('nama')->get(['id', 'nama', 'siasn_instansi_id']);
        $svc = app(RekapDashboardService::class);
        $sampai = (int) Waktu::kini()->format('Y') + $tahun;
        $baris = [];
        $jumlahTahun = [];
        foreach ($instansis as $i) {
            $d = $svc->pensiunUntukInstansi($i->siasn_instansi_id);
            if (! $d || ! $d['ber_id']) {
                $baris[] = [$i->nama, 'belum ada data', '', '', ''];

                continue;
            }
            foreach ($d['jabatan'] as $j) {
                foreach ($j['sel'] as $th => $sel) {
                    if ($th > $sampai) {
                        continue;
                    }
                    $baris[] = [$i->nama, $j['nama'], $th, $sel['jumlah'], $sel['minimal'] ? 'Ya (sebagian disamarkan)' : 'Tidak'];
                    $jumlahTahun[$th] = ($jumlahTahun[$th] ?? 0) + $sel['jumlah'];
                }
            }
        }
        ksort($jumlahTahun);

        return [
            'kolom' => ['Instansi', 'Jabatan (kelompok)', 'Tahun pensiun', 'Jumlah (minimal)', 'Ada sel disamarkan'],
            'baris' => $baris,
            'total' => null,
            'angka' => $jumlahTahun,
        ];
    }

    private function abk(array $p): array
    {
        $rows = DB::table('anjab_abks as a')
            ->join('unit_kerjas as uk', 'uk.id', '=', 'a.unit_kerja_id')
            ->join('instansis as i', 'i.id', '=', 'a.instansi_id')
            ->where('i.is_active', true)
            ->join('jabatans as j', 'j.id', '=', 'a.jabatan_id')
            ->when($p['instansi_id'] ?? null, fn ($q, $x) => $q->where('a.instansi_id', $x))
            ->when($p['tahun'] ?? null, fn ($q, $x) => $q->where('a.tahun', $x))
            ->orderBy('i.nama')->orderBy('uk.nama')
            ->get(['i.nama as instansi', 'uk.nama as unit', 'j.nama as jabatan', 'a.tahun', 'a.total_beban_kerja', 'a.waktu_kerja_efektif',
                'a.kebutuhan_hitung', 'a.kebutuhan', 'a.status', 'a.unit_kerja_id', 'a.jabatan_id']);
        $eks = $this->monitoring->existingAgregat();

        $baris = $rows->map(function ($r) use ($eks) {
            // existing dari agregat Dashboard; unit belum dipadankan = belum ada data (bukan 0)
            $ada = MonitoringService::posisiAda($eks, $r->unit_kerja_id, $r->jabatan_id);
            $existing = $ada ? (int) ($eks['jumlah'][$r->unit_kerja_id.'-'.$r->jabatan_id] ?? 0) : null;
            $ej = $existing ? round($r->total_beban_kerja / ($existing * $r->waktu_kerja_efektif), 2) : null;

            return [$r->instansi, $r->unit, $r->jabatan, $r->tahun, round($r->total_beban_kerja / 60), (float) $r->kebutuhan_hitung, $r->kebutuhan,
                $existing ?? 'belum ada data', $ej, Referensi::pej($ej)['nilai'] ?? '-', $r->status];
        })->all();

        return [
            'kolom' => ['Instansi', 'Unit kerja', 'Jabatan', 'Tahun', 'Beban (jam)', 'Hitung', 'Kebutuhan', 'Existing', 'EJ', 'PEJ', 'Status'],
            'baris' => $baris,
            'total' => null,
            'angka' => ['abk' => count($baris), 'final' => collect($baris)->where(10, 'final')->count()],
        ];
    }

    private function peringatan(array $p): array
    {
        $rows = Peringatan::with(['instansi:id,nama'])->whereIn('status', ['aktif', 'ditindaklanjuti'])
            ->when($p['instansi_id'] ?? null, fn ($q, $x) => $q->where('instansi_id', $x))
            ->orderByRaw("CASE tingkat WHEN 'kritis' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")->get();

        return [
            'kolom' => ['Tingkat', 'Jenis', 'Instansi', 'Peringatan', 'Keterangan', 'Sejak', 'Status', 'Tindak lanjut'],
            'baris' => $rows->map(fn ($r) => [strtoupper($r->tingkat), PeringatanService::ATURAN[$r->kode] ?? $r->kode, $r->instansi?->nama, $r->judul, $r->pesan,
                $r->pertama_terdeteksi_at?->format('Y-m-d'), $r->status, $r->catatan_tindak_lanjut])->all(),
            'total' => null,
            'angka' => $rows->groupBy('tingkat')->map->count()->all(),
        ];
    }

    /** Posisi berkebutuhan sementara beserta ABK final (bila sudah ada): untuk melihat selisih saat beralih ke jalur standar. */
    private function sementaraVsAbk(array $filters): array
    {
        $abk = DB::table('anjab_abks as a')->where('a.status', 'final')
            ->whereRaw('a.tahun = (SELECT MAX(b.tahun) FROM anjab_abks b WHERE b.unit_kerja_id = a.unit_kerja_id AND b.jabatan_id = a.jabatan_id AND b.status = ?)', ['final'])
            ->select('a.unit_kerja_id', 'a.jabatan_id', 'a.kebutuhan', 'a.tahun');
        $eks = $this->monitoring->existingAgregat();

        $rows = DB::table('kebutuhan_sementara as k')
            ->join('instansis as i', 'i.id', '=', 'k.instansi_id')
            ->where('i.is_active', true)
            ->join('unit_kerjas as u', 'u.id', '=', 'k.unit_kerja_id')
            ->join('jabatans as j', 'j.id', '=', 'k.jabatan_id')
            ->leftJoinSub($abk, 'ab', fn ($q) => $q->on('ab.unit_kerja_id', '=', 'k.unit_kerja_id')->on('ab.jabatan_id', '=', 'k.jabatan_id'))
            ->when($filters['instansi_id'] ?? null, fn ($q, $id) => $q->where('k.instansi_id', $id))
            ->when($filters['unit_ids'] ?? null, fn ($q, $ids) => $q->whereIn('k.unit_kerja_id', $ids))
            ->when($filters['jenis'] ?? null, fn ($q, $jenis) => $q->where('j.jenis', $jenis))
            ->orderBy('i.nama')->orderBy('u.nama')->orderBy('j.nama')
            ->get(['i.nama as instansi', 'u.nama as unit', 'j.nama as jabatan', 'k.jumlah as sementara', 'k.status', 'ab.kebutuhan as abk', 'ab.tahun as tahun_abk', 'k.unit_kerja_id', 'k.jabatan_id']);

        $baris = $rows->map(function ($r) use ($eks) {
            $keterangan = $r->abk !== null ? 'ABK final menggantikan' : ($r->status === 'menunggu' ? 'Menunggu persetujuan' : 'Masih sementara');

            return [$r->instansi, $r->unit, $r->jabatan, (int) $r->sementara, $r->abk !== null ? (int) $r->abk : '-', $r->abk !== null ? (int) $r->abk - (int) $r->sementara : '-',
                $r->tahun_abk ?? '-', MonitoringService::posisiAda($eks, $r->unit_kerja_id, $r->jabatan_id) ? (int) ($eks['jumlah'][$r->unit_kerja_id.'-'.$r->jabatan_id] ?? 0) : 'belum ada data', $keterangan];
        })->all();

        $dgAbk = collect($baris)->filter(fn ($b) => $b[4] !== '-');

        return [
            'kolom' => ['Instansi', 'Unit kerja', 'Jabatan', 'Kebutuhan sementara', 'Kebutuhan ABK', 'Selisih (ABK − sementara)', 'Tahun ABK', 'Existing', 'Keterangan'],
            'baris' => $baris,
            'total' => ['Jumlah', '', '', array_sum(array_column($baris, 3)), $dgAbk->sum(4), $dgAbk->sum(5), '', collect($baris)->pluck(7)->filter(fn ($v) => is_int($v))->sum(), ''],
            'angka' => ['posisi' => count($baris), 'sudah_abk' => $dgAbk->count(), 'masih_sementara' => count($baris) - $dgAbk->count()],
        ];
    }
}
