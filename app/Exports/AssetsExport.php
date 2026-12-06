<?php

namespace App\Exports;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AssetsExport implements FromCollection, WithHeadings, WithMapping
{
    /** @param array<string, mixed> $filters */
    public function __construct(protected array $filters = []) {}

    public function collection(): Collection
    {
        return static::query($this->filters)->get();
    }

    /** @param array<string, mixed> $filters */
    public static function query(array $filters): Builder
    {
        return Asset::query()
            ->with('category')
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
            ->orderBy('asset_code');
    }

    /** @param Asset $asset */
    public function map($asset): array
    {
        return [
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
            (float) $asset->purchase_price,
            $asset->purchase_date?->format('Y-m-d'),
        ];
    }

    public function headings(): array
    {
        return ['Kode', 'Nama', 'Kategori', 'Merek', 'Model', 'Serial', 'Lokasi', 'Kondisi', 'Status', 'Jumlah', 'Harga Beli', 'Tanggal Beli'];
    }
}
