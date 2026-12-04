<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Field Work (survey + instalasi) kini menyatu di papan Pekerjaan engineer.
 * Rute lama dialihkan supaya tautan dashboard dan bookmark tetap jalan.
 */
class FieldWorkController extends Controller
{
    public function index(Request $request)
    {
        $legacyTab = $request->query('tab');
        $legacyStatus = (string) $request->query('status', '');

        $type = match ($legacyTab) {
            'installation' => 'installation',
            'survey' => 'survey',
            default => null,
        };

        $tab = in_array($legacyStatus, ['completed', 'cancelled', 'done'], true) ? 'done' : 'active';

        return redirect()->route('teknisi.work.index', array_filter([
            'tab' => $tab,
            'type' => $type,
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
            'technician_id' => is_string($request->query('pic')) ? $request->query('pic') : null,
        ]));
    }
}
