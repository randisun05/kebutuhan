<?php

namespace App\Services\Pusbin;

use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Koneksi keluar dari basis data (konsol Integrasi → Koneksi), meniru pola ApiConnections UJK. Tidak ada cadangan .env.
 *   ApiConnections::http('pusbin')->get('/api/v1/ping');
 * Setiap panggilan dicatat lewat catat() (tanpa token dan tanpa isi body).
 */
class ApiConnections
{
    public static function koneksi(string $key = 'pusbin'): ApiConnection
    {
        $c = ApiConnection::kunci($key);
        if (! $c || ! $c->is_active || ! $c->base_url || ! $c->token) {
            throw new PusbinKonfigurasiException("Koneksi \"{$key}\" belum diatur atau nonaktif (menu Integrasi → Koneksi).");
        }

        return $c;
    }

    public static function http(string $key = 'pusbin'): PendingRequest
    {
        $c = static::koneksi($key);

        return Http::baseUrl(rtrim($c->base_url, '/'))->withToken($c->token)->acceptJson()->timeout(max(1, (int) $c->timeout));
    }

    /** Tambahan KEB: true bila koneksi siap dipakai (aktif, beralamat, bertoken), tanpa melempar exception. */
    public static function aktif(string $key = 'pusbin'): bool
    {
        $c = ApiConnection::kunci($key);

        return (bool) ($c && $c->is_active && $c->base_url && $c->token);
    }

    /** Catat satu panggilan keluar. Status 0 = tidak terhubung. Kegagalan mencatat tidak boleh menggagalkan panggilan. */
    public static function catat(ApiConnection $c, string $method, string $path, int $status, float $mulai, ?string $galat = null): void
    {
        try {
            ApiRequestLog::create([
                'api_connection_id' => $c->id, 'direction' => 'out', 'method' => $method, 'path' => mb_substr($path, 0, 255),
                'status' => $status, 'duration_ms' => (int) round((microtime(true) - $mulai) * 1000),
                'error' => $galat !== null ? mb_substr($galat, 0, 255) : null, 'created_at' => now(),
            ]);
            $c->forceFill(['last_called_at' => now(), 'last_status' => $status])->saveQuietly();
        } catch (\Throwable $e) {
            Log::warning('Integrasi: gagal mencatat log panggilan', ['pesan' => $e->getMessage()]);
        }
    }
}
