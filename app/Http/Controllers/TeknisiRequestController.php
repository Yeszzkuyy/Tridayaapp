<?php

namespace App\Http\Controllers;

use App\Models\PriceRequest;
use App\Models\TechnicalRequest;
use Illuminate\Http\Request;

/**
 * Inbox permintaan engineer: Installation Price dan request engineer dari
 * Sales. Harga instalasi tidak ditampilkan di papan Work karena bukan
 * pekerjaan lapangan.
 */
class TeknisiRequestController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'engineer' ? 'engineer' : 'price';

        $priceRequests = PriceRequest::with(['customer', 'requester', 'assignee'])
            ->latest('id')
            ->paginate(10, ['*'], 'price_page')
            ->withQueryString();

        $engineerRequests = TechnicalRequest::with(['lead.customer', 'requester', 'technician', 'supportUsers'])
            ->where('request_type', '!=', 'estimate')
            ->latest('id')
            ->paginate(10, ['*'], 'engineer_page')
            ->withQueryString();

        $openCounts = [
            'price' => PriceRequest::whereNotIn('status', ['completed', 'cancelled', 'rejected'])->count(),
            'engineer' => TechnicalRequest::where('request_type', '!=', 'estimate')
                ->whereNotIn('status', ['completed', 'cancelled', 'rejected'])
                ->count(),
        ];

        return view('teknisi.requests.index', compact('tab', 'priceRequests', 'engineerRequests', 'openCounts'));
    }
}
