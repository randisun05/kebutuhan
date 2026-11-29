<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Koneksi keluar ke aplikasi ekosistem (kunci `pusbin` = Dashboard). Diatur di menu Integrasi; token terenkripsi dengan APP_KEY
 * dan tidak pernah dikirim ke layar maupun log audit.
 */
class ApiConnection extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected $hidden = ['token'];

    protected $casts = ['token' => 'encrypted', 'is_active' => 'boolean', 'last_called_at' => 'datetime'];

    public static function kunci(string $key): ?self
    {
        return static::where('key', $key)->first();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['key', 'base_url', 'timeout', 'is_active'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('integrasi');
    }
}
