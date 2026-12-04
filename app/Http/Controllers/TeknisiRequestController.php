<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Inbox permintaan kini menjadi tab "Masuk" di papan Pekerjaan engineer.
 * Rute lama dipertahankan sebagai pengalihan agar tautan notifikasi dan
 * tautan lama tidak patah.
 */
class TeknisiRequestController extends Controller
{
    public function index(Request $request)
    {
        $legacyTab = $request->query('tab');

        return redirect()->route('teknisi.work.index', array_filter([
            'tab' => 'incoming',
            'type' => $legacyTab === 'engineer' ? 'request' : 'price',
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
        ]));
    }
}
