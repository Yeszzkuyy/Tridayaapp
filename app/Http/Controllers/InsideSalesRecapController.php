<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InsideSalesRecapController extends Controller
{
    /**
     * Menu Quotation Recap sudah digabung ke Quotation List & Rekap.
     * URL lama tetap hidup agar bookmark/link lama tidak 404.
     */
    public function quotations(Request $request)
    {
        return redirect()->route('inside-sales.quotations.index', $request->query());
    }
}
