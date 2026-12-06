<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Loan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalAssets = Asset::count();
        $totalValue = Asset::query()->selectRaw('COALESCE(SUM(purchase_price * quantity), 0) as total')->value('total');

        $counts = [
            'total' => $totalAssets,
            'tersedia' => Asset::where('status', Asset::STATUS_TERSEDIA)->count(),
            'dipinjam' => Asset::where('status', Asset::STATUS_DIPINJAM)->count(),
            'perawatan' => Asset::where('status', Asset::STATUS_PERAWATAN)->count(),
            'rusak' => Asset::where('status', Asset::STATUS_RUSAK)->count(),
        ];

        $lowStock = Asset::where('quantity', '<=', 2)
            ->where('status', '!=', Asset::STATUS_DIHAPUS)
            ->orderBy('quantity')
            ->get();

        $overdueLoans = Loan::with(['asset', 'borrower'])
            ->where('status', Loan::STATUS_DIPINJAM)
            ->whereDate('expected_return_date', '<', now()->toDateString())
            ->orderBy('expected_return_date')
            ->get();

        $recentLoans = Loan::with(['asset', 'borrower'])
            ->latest()
            ->take(8)
            ->get();

        $recentAssets = Asset::with('category')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalAssets',
            'totalValue',
            'counts',
            'lowStock',
            'overdueLoans',
            'recentLoans',
            'recentAssets',
        ));
    }
}
