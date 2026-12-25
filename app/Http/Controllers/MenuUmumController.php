<?php

namespace App\Http\Controllers;

use App\Support\MenuUmum;
use Illuminate\Http\Request;

/** Administrator menampilkan atau menyembunyikan menu untuk semua pegawai; berlaku bagi semua pengguna. */
class MenuUmumController extends Controller
{
    public function __invoke(Request $request)
    {
        $tampil = $request->validate(['tampil' => 'required|boolean'])['tampil'];
        MenuUmum::atur((bool) $tampil, $request->user()->id);

        return redirect('/posisi-instansi')->with('success', $tampil ? 'Menu untuk semua pegawai ditampilkan.' : 'Menu untuk semua pegawai disembunyikan. Datanya tetap tersimpan.');
    }
}
