<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Satu sakelar AI_PENYEDIA: "lokal" tidak pernah menghubungi AI publik walau kunci publik masih terisi. */
class AiPenyediaTest extends TestCase
{
    /** Muat ulang berkas pengaturan dengan isi .env tertentu. */
    private function env(array $isi): void
    {
        $isi += ['AI_GATEWAY_URL' => 'http://gw:8090/v1', 'AI_GATEWAY_KEY' => 'aig_x', 'GEMINI_API_KEY' => 'AIza1', 'GEMINI_API_KEY_1' => 'AIza1',
            'GEMINI_API_KEY_2' => 'AIza2', 'ANTHROPIC_API_KEY' => 'sk-publik', 'LLM_PROVIDER' => 'gemini'];
        $lama = [];
        foreach ($isi as $k => $v) {
            $lama[$k] = [$_ENV[$k] ?? null, $_SERVER[$k] ?? null];
            $_ENV[$k] = $_SERVER[$k] = $v;
        }
        try {
            config(['gemini' => require config_path('gemini.php')]);
        } finally {
            foreach ($lama as $k => [$e, $s]) {
                if ($e === null) { unset($_ENV[$k]); } else { $_ENV[$k] = $e; }
                if ($s === null) { unset($_SERVER[$k]); } else { $_SERVER[$k] = $s; }
            }
        }
    }

    private function balas(int $status = 200): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response($status === 200
            ? ['candidates' => [['content' => ['parts' => [['text' => '{"a":"b"}']]], 'finishReason' => 'STOP']], 'usageMetadata' => ['promptTokenCount' => 1, 'candidatesTokenCount' => 1]]
            : ['error' => ['code' => $status, 'message' => 'gagal', 'status' => 'UNAVAILABLE']], $status)]);
    }

    /** @return array<int, string> "alamat|token" setiap permintaan yang terkirim */
    private function terkirim(): array
    {
        return Http::recorded()->map(fn ($r) => $r[0]->url().'|'.($r[0]->header('x-goog-api-key')[0] ?? ''))->values()->all();
    }

    private const LOKAL = 'http://gw:8090/v1beta/models/lokal-cepat:generateContent|aig_x';

    public static function penulisanUrl(): array
    {
        return [['http://gw:8090'], ['http://gw:8090/'], ['http://gw:8090/v1'], ['http://gw:8090/v1beta/']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('penulisanUrl')]
    public function test_lokal_hanya_ke_gateway(string $url): void
    {
        $this->env(['AI_PENYEDIA' => 'lokal', 'AI_GATEWAY_URL' => $url]);
        $this->balas();
        $this->panggil();
        $this->assertSame([self::LOKAL], $this->terkirim());
    }

    public function test_lokal_gagal_tidak_pindah_ke_publik(): void
    {
        $this->env(['AI_PENYEDIA' => 'lokal']);
        $this->balas(504);
        try { $this->panggil(); } catch (\Throwable) { }
        $this->assertNotEmpty($this->terkirim());
        $this->assertSame([self::LOKAL], array_values(array_unique($this->terkirim())));
    }

    public function test_lokal_tanpa_token_tidak_mengirim_apa_pun(): void
    {
        $this->env(['AI_PENYEDIA' => 'lokal', 'AI_GATEWAY_KEY' => '']);
        $this->balas();
        try { $this->panggil(); } catch (\Throwable) { }
        $this->assertSame([], $this->terkirim());
    }

    public function test_gemini_dan_kosong_seperti_semula(): void
    {
        foreach (['gemini', ''] as $nilai) {
            $this->env(['AI_PENYEDIA' => $nilai]);
            $this->balas();
            $this->panggil();
            $this->assertCount(1, $this->terkirim());
            $this->assertStringStartsWith('https://generativelanguage.googleapis.com/v1beta/models/gemini-', $this->terkirim()[0]);
            $this->assertStringContainsString('|AIza', $this->terkirim()[0]);
        }
    }

    private function panggil(): void
    {
        app(\App\Services\Ai\GeminiClient::class)->generate('u');
    }
}
