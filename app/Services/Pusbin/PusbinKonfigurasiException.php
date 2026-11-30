<?php

namespace App\Services\Pusbin;

/** Gagal permanen: koneksi belum diatur/nonaktif, alamat salah (404), parameter ditolak. Mengulang tidak membantu. 401/403 kini sementara (T-19). */
class PusbinKonfigurasiException extends \RuntimeException {}
