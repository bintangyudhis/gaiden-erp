<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Jumlah baris per halaman untuk daftar API, dibatasi supaya satu
     * permintaan tidak bisa menarik seluruh isi tabel sekaligus.
     */
    protected function perPage(Request $request): int
    {
        return max(1, min(100, $request->integer('per_page', 15)));
    }
}
