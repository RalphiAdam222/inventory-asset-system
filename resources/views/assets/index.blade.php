<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Daftar Aset') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-6">
                @if (session('status'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="flex flex-wrap justify-between items-center gap-2">
                    <h3 class="font-semibold text-lg">Semua Aset</h3>
                    <div class="flex gap-2">
                        @can('export', App\Models\Asset::class)
                            <a href="{{ route('assets.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 text-sm">Export Excel (.xlsx)</a>
                            <a href="{{ route('assets.export', array_merge(request()->query(), ['format' => 'csv'])) }}" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 text-sm">Export CSV</a>
                        @endcan
                        @can('create', App\Models\Asset::class)
                            <a href="{{ route('assets.create') }}" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700 text-sm">+ Tambah Aset</a>
                        @endcan
                    </div>
                </div>

                {{-- Filter & cari --}}
                <form method="GET" action="{{ route('assets.index') }}" class="flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama / kode / serial / merek…"
                        class="border-gray-300 rounded-md shadow-sm flex-1 min-w-48" />
                    <select name="category_id" class="border-gray-300 rounded-md shadow-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="border-gray-300 rounded-md shadow-sm">
                        <option value="">Semua Status</option>
                        @foreach (App\Models\Asset::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="condition" class="border-gray-300 rounded-md shadow-sm">
                        <option value="">Semua Kondisi</option>
                        @foreach (App\Models\Asset::CONDITIONS as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['condition'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="Lokasi…"
                        class="border-gray-300 rounded-md shadow-sm w-36" />
                    <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded hover:bg-gray-700">Filter</button>
                    <a href="{{ route('assets.index') }}" class="px-4 py-2 text-gray-600 hover:underline">Reset</a>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-gray-500">
                                <th class="py-2 pr-4">Kode</th>
                                <th class="py-2 pr-4">Nama</th>
                                <th class="py-2 pr-4">Kategori</th>
                                <th class="py-2 pr-4">Lokasi</th>
                                <th class="py-2 pr-4">Kondisi</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4">Jumlah</th>
                                <th class="py-2 pr-4">Harga Beli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assets as $asset)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 pr-4 font-mono">{{ $asset->asset_code }}</td>
                                    <td class="py-2 pr-4">
                                        <a href="{{ route('assets.show', $asset) }}" class="text-indigo-700 hover:underline">{{ $asset->name }}</a>
                                        <div class="text-xs text-gray-500">{{ $asset->brand }} {{ $asset->model }} · {{ $asset->serial_number ?? 'tanpa serial' }}</div>
                                    </td>
                                    <td class="py-2 pr-4">{{ $asset->category->name }}</td>
                                    <td class="py-2 pr-4">{{ $asset->location ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $asset->conditionLabel() }}</td>
                                    <td class="py-2 pr-4">{{ $asset->statusLabel() }}</td>
                                    <td class="py-2 pr-4">{{ $asset->quantity }} (tersedia {{ $asset->availableQuantity() }})</td>
                                    <td class="py-2 pr-4">Rp {{ number_format($asset->purchase_price, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-4 text-gray-500">Tidak ada aset yang cocok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $assets->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
