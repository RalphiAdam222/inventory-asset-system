<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard Inventaris') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Kartu statistik --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Total Aset</div>
                    <div class="text-2xl font-bold">{{ $totalAssets }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Total Nilai Aset</div>
                    <div class="text-2xl font-bold">Rp {{ number_format($totalValue, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Tersedia</div>
                    <div class="text-2xl font-bold text-green-600">{{ $counts['tersedia'] }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Dipinjam</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $counts['dipinjam'] }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Perawatan</div>
                    <div class="text-2xl font-bold text-yellow-600">{{ $counts['perawatan'] }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Rusak</div>
                    <div class="text-2xl font-bold text-red-600">{{ $counts['rusak'] }}</div>
                </div>
            </div>

            {{-- Peringatan stok menipis --}}
            @if ($lowStock->isNotEmpty())
                <div class="bg-yellow-50 border border-yellow-300 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-lg text-yellow-800">Stok Menipis (jumlah ≤ 2)</h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($lowStock as $asset)
                            <li>
                                <a href="{{ route('assets.show', $asset) }}" class="text-indigo-700 hover:underline">
                                    {{ $asset->asset_code }} — {{ $asset->name }}
                                </a>
                                <span class="text-gray-600">· sisa {{ $asset->quantity }} unit · {{ $asset->location ?? 'tanpa lokasi' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Peminjaman terlambat --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-lg">Peminjaman Terlambat</h3>
                        <a href="{{ route('loans.index', ['overdue' => 1]) }}" class="text-sm text-indigo-600 hover:underline">Lihat semua →</a>
                    </div>
                    @forelse ($overdueLoans as $loan)
                        <div class="border-b py-3 flex justify-between gap-4">
                            <div>
                                <a href="{{ route('loans.show', $loan) }}" class="font-medium text-indigo-700 hover:underline">
                                    {{ $loan->asset->asset_code }} — {{ $loan->asset->name }}
                                </a>
                                <div class="text-sm text-gray-500">
                                    Dipinjam {{ $loan->borrower->name }} · jatuh tempo {{ $loan->expected_return_date->format('d M Y') }}
                                </div>
                            </div>
                            <span class="text-sm px-2 py-1 rounded bg-red-100 text-red-700 h-fit font-semibold">Terlambat</span>
                        </div>
                    @empty
                        <p class="text-gray-500">Tidak ada peminjaman yang terlambat.</p>
                    @endforelse
                </div>
            </div>

            {{-- Peminjaman terbaru --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-lg">Peminjaman Terbaru</h3>
                        <a href="{{ route('loans.index') }}" class="text-sm text-indigo-600 hover:underline">Lihat semua →</a>
                    </div>
                    @forelse ($recentLoans as $loan)
                        <div class="border-b py-3 flex justify-between gap-4">
                            <div>
                                <a href="{{ route('loans.show', $loan) }}" class="font-medium text-indigo-700 hover:underline">
                                    {{ $loan->asset->asset_code }} — {{ $loan->asset->name }}
                                </a>
                                <div class="text-sm text-gray-500">
                                    {{ $loan->borrower->name }} · {{ $loan->loan_date->format('d M Y') }} → {{ $loan->expected_return_date->format('d M Y') }}
                                </div>
                            </div>
                            <span class="text-sm px-2 py-1 rounded bg-gray-100 h-fit">{{ $loan->statusLabel() }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500">Belum ada peminjaman.</p>
                    @endforelse
                </div>
            </div>

            {{-- Aset terbaru --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-lg">Aset Terbaru</h3>
                        <a href="{{ route('assets.index') }}" class="text-sm text-indigo-600 hover:underline">Lihat semua →</a>
                    </div>
                    @forelse ($recentAssets as $asset)
                        <div class="border-b py-2 flex justify-between gap-4">
                            <a href="{{ route('assets.show', $asset) }}" class="hover:underline">
                                {{ $asset->asset_code }} — {{ $asset->name }}
                            </a>
                            <span class="text-sm px-2 py-1 rounded bg-gray-100 h-fit">{{ $asset->statusLabel() }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500">Belum ada aset.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
