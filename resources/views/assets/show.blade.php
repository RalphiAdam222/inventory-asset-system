<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $asset->asset_code }} — {{ $asset->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Detail aset --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap justify-between items-start gap-2 mb-4">
                    <h3 class="font-semibold text-lg">Detail Aset</h3>
                    <div class="flex gap-2">
                        @can('create', App\Models\Loan::class)
                            @if ($asset->isAvailable())
                                <a href="{{ route('loans.create', ['asset_id' => $asset->id]) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 text-sm">Pinjam Aset Ini</a>
                            @endif
                        @endcan
                        @can('update', $asset)
                            <a href="{{ route('assets.edit', $asset) }}" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700 text-sm">Ubah</a>
                        @endcan
                        @can('delete', $asset)
                            <form method="POST" action="{{ route('assets.destroy', $asset) }}" onsubmit="return confirm('Tandai aset ini sebagai dihapus?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 text-sm">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>

                <dl class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-gray-500">Kode</dt><dd class="font-mono font-medium">{{ $asset->asset_code }}</dd></div>
                    <div><dt class="text-gray-500">Kategori</dt><dd>{{ $asset->category->name }}</dd></div>
                    <div><dt class="text-gray-500">Merek / Model</dt><dd>{{ $asset->brand ?? '—' }} {{ $asset->model ?? '' }}</dd></div>
                    <div><dt class="text-gray-500">Nomor Serial</dt><dd class="font-mono">{{ $asset->serial_number ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Lokasi</dt><dd>{{ $asset->location ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Tanggal Beli</dt><dd>{{ $asset->purchase_date?->format('d M Y') ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Harga Beli</dt><dd>Rp {{ number_format($asset->purchase_price, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Nilai Total</dt><dd>Rp {{ number_format($asset->totalValue(), 0, ',', '.') }}</dd></div>
                    <div><dt class="text-gray-500">Kondisi</dt><dd>{{ $asset->conditionLabel() }}</dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd>{{ $asset->statusLabel() }}</dd></div>
                    <div><dt class="text-gray-500">Jumlah</dt><dd>{{ $asset->quantity }} unit (tersedia {{ $asset->availableQuantity() }})</dd></div>
                    <div><dt class="text-gray-500">Ditugaskan ke</dt><dd>{{ $asset->assignee?->name ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- Riwayat peminjaman --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-lg mb-4">Riwayat Peminjaman</h3>
                @forelse ($asset->loans as $loan)
                    <div class="border-b py-3 flex justify-between gap-4">
                        <div>
                            <a href="{{ route('loans.show', $loan) }}" class="font-medium text-indigo-700 hover:underline">
                                {{ $loan->borrower->name }}
                            </a>
                            <div class="text-sm text-gray-500">
                                {{ $loan->loan_date->format('d M Y') }} → {{ $loan->expected_return_date->format('d M Y') }}
                                @if ($loan->actual_return_date)
                                    · kembali {{ $loan->actual_return_date->format('d M Y') }}
                                @endif
                            </div>
                        </div>
                        <span class="text-sm px-2 py-1 rounded bg-gray-100 h-fit">{{ $loan->statusLabel() }}</span>
                    </div>
                @empty
                    <p class="text-gray-500">Aset ini belum pernah dipinjam.</p>
                @endforelse
            </div>

            {{-- Riwayat aktivitas --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-lg mb-4">Riwayat Aktivitas</h3>
                @forelse ($asset->histories as $history)
                    <div class="border-b py-2 text-sm">
                        <span class="font-medium">{{ $history->actionLabel() }}</span>
                        @if ($history->old_value || $history->new_value)
                            <span class="text-gray-500">({{ $history->old_value ?? '—' }} → {{ $history->new_value ?? '—' }})</span>
                        @endif
                        @if ($history->note)
                            <span class="text-gray-600">— {{ $history->note }}</span>
                        @endif
                        <div class="text-xs text-gray-400">{{ $history->user?->name ?? 'Sistem' }} · {{ $history->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <p class="text-gray-500">Belum ada riwayat.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
