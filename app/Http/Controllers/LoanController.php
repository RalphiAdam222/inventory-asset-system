<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $loans = Loan::query()
            ->with(['asset', 'borrower'])
            ->when(! $user->isAdmin() && ! $user->isStaff(), function ($query) use ($user) {
                $query->where('borrower_id', $user->id);
            })
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('overdue'), fn ($query) => $query
                ->where('status', Loan::STATUS_DIPINJAM)
                ->whereDate('expected_return_date', '<', now()->toDateString()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('loans.index', compact('loans'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Loan::class);

        $assetId = $request->query('asset_id');
        $assets = Asset::where('status', Asset::STATUS_TERSEDIA)
            ->orderBy('name')
            ->get();

        return view('loans.create', [
            'assets' => $assets,
            'users' => User::orderBy('name')->get(),
            'selectedAssetId' => $assetId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Loan::class);

        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'borrower_id' => ['required', 'exists:users,id'],
            'loan_date' => ['required', 'date'],
            'expected_return_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'notes' => ['nullable', 'string'],
        ]);

        $asset = Asset::findOrFail($data['asset_id']);

        if (! $asset->isAvailable()) {
            return back()->withErrors([
                'asset_id' => 'Aset tidak tersedia untuk dipinjam (stok habis atau status bukan Tersedia).',
            ])->withInput();
        }

        $loan = Loan::create([
            ...$data,
            'approved_by' => $request->user()->id,
            'status' => Loan::STATUS_DIPINJAM,
        ]);

        // Jika unit terakhir yang tersedia ikut dipinjam, status aset jadi Dipinjam.
        if ($asset->availableQuantity() === 0) {
            $asset->update(['status' => Asset::STATUS_DIPINJAM]);
        }

        $asset->logHistory(
            $request->user(),
            AssetHistory::ACTION_BORROWED,
            Asset::STATUS_TERSEDIA,
            $asset->fresh()->status,
            "Dipinjam oleh {$loan->borrower->name}, kembali paling lambat {$loan->expected_return_date->format('d M Y')}."
        );

        return redirect()->route('loans.show', $loan)
            ->with('status', "Peminjaman {$asset->asset_code} berhasil dicatat.");
    }

    public function show(Loan $loan): View
    {
        Gate::authorize('view', $loan);

        $loan->load(['asset', 'borrower', 'approver']);

        return view('loans.show', compact('loan'));
    }

    /** Proses pengembalian aset. */
    public function returnLoan(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('returnLoan', $loan);

        if ($loan->isReturned()) {
            return back()->withErrors(['loan' => 'Peminjaman ini sudah dikembalikan.']);
        }

        $data = $request->validate([
            'actual_return_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'condition_on_return' => ['required', 'in:'.implode(',', array_keys(Asset::CONDITIONS))],
            'return_notes' => ['nullable', 'string'],
        ]);

        $asset = $loan->asset;
        $oldStatus = $asset->status;

        $loan->update([
            ...$data,
            'status' => Loan::STATUS_DIKEMBALIKAN,
        ]);

        // Status aset setelah kembali, sesuai kondisi saat dikembalikan.
        $newStatus = match ($data['condition_on_return']) {
            Asset::CONDITION_RUSAK_BERAT => Asset::STATUS_RUSAK,
            Asset::CONDITION_PERLU_PERAWATAN => Asset::STATUS_PERAWATAN,
            default => $asset->availableQuantity() > 0 ? Asset::STATUS_TERSEDIA : Asset::STATUS_DIPINJAM,
        };

        $asset->update([
            'status' => $newStatus,
            'condition' => $data['condition_on_return'],
        ]);

        $asset->logHistory(
            $request->user(),
            AssetHistory::ACTION_RETURNED,
            $oldStatus,
            $newStatus,
            "Dikembalikan oleh {$loan->borrower->name} dalam kondisi {$asset->conditionLabel()}."
        );

        return redirect()->route('loans.show', $loan)
            ->with('status', "Aset {$asset->asset_code} sudah dikembalikan, status kini {$asset->statusLabel()}.");
    }
}
