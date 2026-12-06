<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Daftar Peminjaman') }}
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
                    <h3 class="font-semibold text-lg">Semua Peminjaman</h3>
                    <div class="flex gap-2">
                        <a href="{{ route('loans.index', ['overdue' => 1]) }}" class="bg-red-100 text-red-700 px-4 py-2 rounded hover:bg-red-200 text-sm">Hanya Terlambat</a>
                        @can('create', App\Models\Loan::class)
                            <a href="{{ route('loans.create') }}" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700 text-sm">+ Buat Peminjaman</a>
                        @endcan
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-gray-500">
                                <th class="py-2 pr-4">Aset</th>
                                <th class="py-2 pr-4">Peminjam</th>
                                <th class="py-2 pr-4">Tanggal Pinjam</th>
                                <th class="py-2 pr-4">Jatuh Tempo</th>
                                <th class="py-2 pr-4">Tanggal Kembali</th>
                                <th class="py-2 pr-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($loans as $loan)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 pr-4">
                                        <a href="{{ route('loans.show', $loan) }}" class="text-indigo-700 hover:underline">{{ $loan->asset->asset_code }} — {{ $loan->asset->name }}</a>
                                    </td>
                                    <td class="py-2 pr-4">{{ $loan->borrower->name }}</td>
                                    <td class="py-2 pr-4">{{ $loan->loan_date->format('d M Y') }}</td>
                                    <td class="py-2 pr-4">{{ $loan->expected_return_date->format('d M Y') }}</td>
                                    <td class="py-2 pr-4">{{ $loan->actual_return_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="py-2 pr-4">
                                        @if ($loan->isOverdue())
                                            <span class="text-red-600 font-semibold">Terlambat</span>
                                        @else
                                            {{ $loan->statusLabel() }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-gray-500">Tidak ada peminjaman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $loans->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
