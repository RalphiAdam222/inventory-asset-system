<?php

namespace App\Http\Controllers;

use App\Exports\AssetsExport;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category_id', 'status', 'location', 'condition']);

        $assets = Asset::query()
            ->with(['category', 'assignee'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('asset_code', 'like', "%{$q}%")
                        ->orWhere('serial_number', 'like', "%{$q}%")
                        ->orWhere('brand', 'like', "%{$q}%");
                });
            })
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', 'like', "%{$location}%"))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $locations = Asset::distinct()->whereNotNull('location')->orderBy('location')->pluck('location');

        return view('assets.index', compact('assets', 'categories', 'locations', 'filters'));
    }

    public function create(): View
    {
        Gate::authorize('create', Asset::class);

        return view('assets.create', [
            'categories' => Category::orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Asset::class);

        $data = $this->validatedData($request);

        $asset = Asset::create($data);
        $asset->logHistory($request->user(), AssetHistory::ACTION_CREATED, null, $asset->asset_code, 'Aset baru dibuat.');

        return redirect()->route('assets.show', $asset)
            ->with('status', "Aset {$asset->asset_code} berhasil dibuat.");
    }

    public function show(Asset $asset): View
    {
        $asset->load(['category', 'assignee', 'loans.borrower', 'histories.user']);

        return view('assets.show', compact('asset'));
    }

    public function edit(Asset $asset): View
    {
        Gate::authorize('update', $asset);

        return view('assets.edit', [
            'asset' => $asset,
            'categories' => Category::orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('update', $asset);

        $data = $this->validatedData($request, $asset);
        $oldStatus = $asset->status;

        $asset->update($data);

        if ($oldStatus !== $asset->status) {
            $asset->logHistory(
                $request->user(),
                $asset->status === Asset::STATUS_PERAWATAN ? AssetHistory::ACTION_MAINTENANCE : AssetHistory::ACTION_UPDATED,
                $oldStatus,
                $asset->status,
                'Status aset diubah.'
            );
        } else {
            $asset->logHistory($request->user(), AssetHistory::ACTION_UPDATED, null, null, 'Data aset diubah.');
        }

        return redirect()->route('assets.show', $asset)
            ->with('status', "Aset {$asset->asset_code} berhasil diubah.");
    }

    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('delete', $asset);

        $asset->update(['status' => Asset::STATUS_DIHAPUS]);
        $asset->logHistory($request->user(), AssetHistory::ACTION_UPDATED, Asset::STATUS_TERSEDIA, Asset::STATUS_DIHAPUS, 'Aset ditandai dihapus (soft delete status).');

        return redirect()->route('assets.index')
            ->with('status', "Aset {$asset->asset_code} ditandai sebagai dihapus.");
    }

    /**
     * Export aset. ?format=xlsx (default, via maatwebsite/excel)
     * atau ?format=csv. Menghormati filter yang sama dengan halaman index.
     */
    public function export(Request $request): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('export', Asset::class);

        $format = $request->query('format', 'xlsx');

        if ($format === 'csv') {
            return $this->exportCsv($request);
        }

        return Excel::download(
            new AssetsExport($request->only(['q', 'category_id', 'status', 'location', 'condition'])),
            'daftar-aset-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    protected function exportCsv(Request $request): StreamedResponse
    {
        $assets = AssetsExport::query($request->only(['q', 'category_id', 'status', 'location', 'condition']))->get();

        $filename = 'daftar-aset-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($assets) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Kode', 'Nama', 'Kategori', 'Merek', 'Model', 'Serial', 'Lokasi', 'Kondisi', 'Status', 'Jumlah', 'Harga Beli', 'Tanggal Beli']);

            foreach ($assets as $asset) {
                fputcsv($handle, [
                    $asset->asset_code,
                    $asset->name,
                    $asset->category?->name,
                    $asset->brand,
                    $asset->model,
                    $asset->serial_number,
                    $asset->location,
                    $asset->conditionLabel(),
                    $asset->statusLabel(),
                    $asset->quantity,
                    $asset->purchase_price,
                    $asset->purchase_date?->format('Y-m-d'),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255', 'unique:assets,serial_number'.($asset ? ','.$asset->id : '')],
            'location' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['required', 'in:'.implode(',', array_keys(Asset::CONDITIONS))],
            'status' => ['required', 'in:'.implode(',', array_keys(Asset::STATUSES))],
            'quantity' => ['required', 'integer', 'min:1'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
    }
}
