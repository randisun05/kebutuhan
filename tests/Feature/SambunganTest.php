<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\Sambungan;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Tombol "Sambungkan" (paket 2.4.0): dari alamat dan token sampai data mengalir, berhenti dengan pesan yang jelas. */
class SambunganTest extends TestCase
{
    use RefreshDatabase;

    /** Kaitan untuk lingkungan yang tabelnya perlu disiapkan lain (mis. DSB sendiri). */
    protected function siapkanSkema(): void {}

    private array $ping = ['ok' => true, 'client' => 'Aplikasi Uji', 'datasets' => ['uji-a', 'uji-b'], 'read_scopes' => ['referensi']];

    /** @var array{0: int, 1: array}|null jawaban paksa untuk semua permintaan */
    private ?array $paksa = null;

    private int $tolak = 0;

    /** @var list<string> */
    private array $jejak = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSkema();
        config(['sambungan' => ['kirim' => ['uji-a' => 'data A', 'uji-b' => 'data B'], 'baca' => ['referensi'], 'acuan' => ['uji:cocokkan'], 'ambil' => ['uji:tarik']]]);
        foreach (['integrasi:sinkron-referensi', 'uji:cocokkan', 'uji:tarik', 'integrasi:rekonsiliasi'] as $nama) {
            $this->perintah($nama);
        }
        IntegrasiDataset::query()->delete();
        ApiConnection::query()->delete();
        foreach (['uji-a', 'uji-b'] as $kode) {
            IntegrasiDataset::create(['kode' => $kode, 'kelas_sumber' => SumberSambungan::class, 'aktif' => false, 'ukuran_batch' => 2]);
        }
        Http::fake(function ($r) {
            if ($this->paksa) {
                return Http::response($this->paksa[1], $this->paksa[0]);
            }
            $n = count($r['items'] ?? []);

            return str_ends_with($r->url(), '/ping') ? Http::response($this->ping)
                : Http::response(['status' => 'ok', 'accepted' => $n - $this->tolak, 'rejected' => $this->tolak, 'errors' => $this->tolak ? [['item' => 0, 'field' => 'x', 'message' => 'salah']] : []]);
        });
    }

    private function perintah(string $nama, int $kode = 0, string $keluaran = ''): void
    {
        $jejak = &$this->jejak;
        $this->app->make(Kernel::class)->registerCommand(new ClosureCommand($nama, function () use ($nama, $kode, $keluaran, &$jejak) {
            $jejak[] = $nama;
            $keluaran && $this->line($keluaran);
            $nama === 'integrasi:rekonsiliasi' && Paket::catatRekonsiliasi(true, 'cocok');

            return $kode;
        }));
    }

    private function langkah(string $kode, array $isian = []): array
    {
        return app(Sambungan::class)->jalankan($kode, $isian);
    }

    public function test_dari_alamat_dan_token_sampai_data_mengalir(): void
    {
        $this->assertSame('terputus', Sambungan::keadaan(0)['kode']);
        $rencana = array_column(app(Sambungan::class)->rencana(), 'kode');
        $this->assertSame(['koneksi', 'acuan', 'kirim:uji-a', 'kirim:uji-b', 'ambil', 'cek'], $rencana);

        $h = $this->langkah('koneksi', ['base_url' => ' https://dsb.test/api/v1/ ', 'token' => " pusbin_rahasia\n"]);
        $this->assertSame('selesai', $h['status'], $h['pesan']);
        $this->assertSame(['https://dsb.test', 'pusbin_rahasia', true], [ApiConnection::sole()->base_url, ApiConnection::sole()->token, ApiConnection::sole()->is_active]);
        $this->assertStringNotContainsString('pusbin_rahasia', json_encode([$h, Sambungan::formulir()]));

        foreach (array_slice($rencana, 1) as $l) {
            $h = $this->langkah($l);
            $this->assertSame('selesai', $h['status'], "$l: {$h['pesan']}");
        }
        $this->assertSame(['integrasi:sinkron-referensi', 'uji:cocokkan', 'uji:tarik', 'integrasi:rekonsiliasi'], $this->jejak);
        $this->assertSame(6, (int) IntegrasiOutbox::where('status', 'terkirim')->sum('diterima'));
        $this->assertSame('lancar', Sambungan::keadaan(0)['kode']);
        $this->assertSame('tindakan', Sambungan::keadaan(2)['kode']);

        // diulang: tidak ada kiriman ganda, dan saklar yang dimatikan admin dihormati
        IntegrasiDataset::where('kode', 'uji-b')->update(['aktif' => false]);
        foreach ($rencana as $l) {
            $hasil[$l] = $this->langkah($l, ['base_url' => 'https://dsb.test', 'token' => ''])['status'];
        }
        $this->assertSame(['selesai', 'selesai', 'selesai', 'dilewati', 'selesai', 'selesai'], array_values($hasil));
        $this->assertSame(4, IntegrasiOutbox::count());
        $this->assertFalse(IntegrasiDataset::firstWhere('kode', 'uji-b')->aktif);
    }

    public function test_isian_salah_tidak_menimpa_koneksi_yang_sudah_jalan(): void
    {
        $this->langkah('koneksi', ['base_url' => 'https://dsb.test', 'token' => 'baik']);
        $kasus = [
            [401, ['message' => 'Token tidak valid atau tidak ada.'], 'Token ditolak'],
            [401, ['message' => 'Token kedaluwarsa. Minta token baru ke admin PUSBIN.'], 'sudah kedaluwarsa'],
            [403, ['message' => 'Alamat IP tidak diizinkan untuk klien ini.'], 'alamat IP server'],
            [403, ['message' => 'Klien API dinonaktifkan.'], 'dinonaktifkan'],
            [404, [], 'bukan Dashboard'],
            [503, [], 'sedang bermasalah'],
            [200, ['halo' => 1], 'bukan Dashboard'],
            [200, ['datasets' => ['uji-a']] + $this->ping, 'Lengkapi izin'],
            [200, ['read_scopes' => []] + $this->ping, 'Lengkapi izin'],
        ];
        foreach ($kasus as [$kode, $isi, $pesan]) {
            $this->paksa = [$kode, $isi];
            $h = $this->langkah('koneksi', ['base_url' => 'https://lain.test', 'token' => 'salah']);
            $this->assertSame('gagal', $h['status']);
            $this->assertStringContainsString($pesan, $h['pesan']);
            $this->assertSame(['https://dsb.test', 'baik'], [ApiConnection::sole()->base_url, ApiConnection::sole()->token]);
        }
        $this->paksa = null;
        foreach (['', 'dashboard', 'ftp://dsb.test', 'https://a:b@dsb.test', 'https://dsb.test/?x=1'] as $url) {
            $this->assertStringContainsString('Alamat Dashboard belum benar', $this->langkah('koneksi', ['base_url' => $url, 'token' => 'x'])['pesan']);
        }
        ApiConnection::query()->delete();
        $this->assertStringContainsString('Token belum diisi', $this->langkah('koneksi', ['base_url' => 'https://dsb.test'])['pesan']);
        $this->assertSame(0, ApiConnection::count());
    }

    public function test_berhenti_dengan_sebab_yang_jelas(): void
    {
        $this->assertSame('gagal', $this->langkah('kirim:tidak-ada')['status']);
        $this->langkah('koneksi', ['base_url' => 'https://dsb.test', 'token' => 'baik']);

        $this->perintah('uji:cocokkan', 1, 'Sinkron referensi gagal: DSB menolak otorisasi: HTTP 403 x');
        $h = $this->langkah('acuan');
        $this->assertSame('gagal', $h['status']);
        $this->assertStringContainsString('Lengkapi izin', $h['pesan']);
        $this->assertFalse(IntegrasiDataset::where('aktif', true)->exists());
        $this->perintah('uji:cocokkan');
        $this->langkah('acuan');

        $this->tolak = 1;
        $h = $this->langkah('kirim:uji-a');
        $this->assertSame('perhatian', $h['status']);
        $this->assertStringContainsString('2 data ditolak', $h['pesan']);

        $this->paksa = [500, []];
        $c = ApiConnection::kunci('pusbin');
        $this->assertSame('lancar', Sambungan::keadaan(0)['kode']);
        $this->assertSame('gagal', $this->langkah('koneksi', ['base_url' => 'https://baru.uji', 'token' => 'x'])['status']);
        $this->assertSame('lancar', Sambungan::keadaan(0)['kode'], 'isian lain yang salah tidak mengubah keadaan koneksi lama');
        $this->assertSame('gagal', $this->langkah('koneksi', ['base_url' => $c->base_url])['status']);
        $this->assertSame('terputus', Sambungan::keadaan(0)['kode'], 'koneksi yang sama gagal: keadaan ikut berubah');
        $this->assertStringContainsString('sedang bermasalah', $this->langkah('kirim:uji-b')['pesan']);
        $this->assertSame('terputus', Sambungan::keadaan(0)['kode']);
        $this->assertStringContainsString('masih berjalan otomatis', $this->langkah('cek')['pesan']);
        $this->paksa = [403, []];
        ApiConnection::query()->update(['last_status' => 403]);
        $this->assertSame('tindakan', Sambungan::keadaan(0)['kode']);
        ApiConnection::query()->update(['is_active' => false]);
        $this->assertSame('terputus', Sambungan::keadaan(0)['kode']);
    }
}

class SumberSambungan implements SumberDataset
{
    public function kode(): string
    {
        return 'uji';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $items = array_slice(array_map(fn ($i) => ['kode_ref' => "R$i", 'versi' => 1], range(1, 3)), (int) $kursor, $batas);

        return new HasilSumber($items, (string) ((int) $kursor + count($items)));
    }
}
