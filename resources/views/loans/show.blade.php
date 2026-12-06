<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Detail Peminjaman') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-gray-500">Aset</dt><dd><a href="{{ route('assets.show', $loan->asset) }}" class="text-indigo-700 hover:underline font-medium">{{ $loan->asset->asset_code }} — {{ $loan->asset->name }}</a></dd></div>
                    <div><dt class="text-gray-500">Peminjam</dt><dd>{{ $loan->borrower->name }} ({{ $loan->borrower->email }})</dd></div>
                    <div><dt class="text-gray-500">Tanggal Pinjam</dt><dd>{{ $loan->loan_date->format('d M Y') }}</dd></div>
                    <div><dt class="text-gray-500">Jatuh Tempo</dt><dd>{{ $loan->expected_return_date->format('d M Y') }}</dd></div>
                    <div><dt class="text-gray-500">Tanggal Kembali</dt><dd>{{ $loan->actual_return_date?->format('d M Y') ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd>{{ $loan->statusLabel() }}</dd></div>
                    <div><dt class="text-gray-500">Disetujui oleh</dt><dd>{{ $loan->approver?->name ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Kondisi saat Kembali</dt><dd>{{ $loan->condition_on_return ? (App\Models\Asset::CONDITIONS[$loan->condition_on_return] ?? $loan->condition_on_return) : '—' }}</dd></div>
                    <div><dt class="text-gray-500">Catatan</dt><dd>{{ $loan->notes ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Catatan Pengembalian</dt><dd>{{ $loan->return_notes ?? '—' }}</dd></div>
                </dl>

                @if ($loan->isOverdue())
                    <p class="mt-4 text-red-600 font-semibold text-sm">Peminjaman ini sudah melewati tanggal kembali yang dijanjikan.</p>
                @endif
            </div>

            @can('returnLoan', $loan)
                @if (! $loan->isReturned())
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-semibold text-lg mb-4">Proses Pengembalian</h3>
                        <form method="POST" action="{{ route('loans.return', $loan) }}" class="space-y-4">
                            @csrf
                            <div>
                                <x-input-label for="actual_return_date" :value="__('Tanggal Kembali')" />
                                <x-text-input id="actual_return_date" name="actual_return_date" type="date" class="block mt-1 w-full" :value="old('actual_return_date', now()->format('Y-m-d'))" required />
                                <x-input-error :messages="$errors->get('actual_return_date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="condition_on_return" :value="__('Kondisi saat Dikembalikan')" />
                                <select id="condition_on_return" name="condition_on_return" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                                    @foreach (App\Models\Asset::CONDITIONS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('condition_on_return', 'baik') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('condition_on_return')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="return_notes" :value="__('Catatan Pengembalian')" />
                                <textarea id="return_notes" name="return_notes" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('return_notes') }}</textarea>
                            </div>
                            <x-primary-button>{{ __('Tandai Sudah Dikembalikan') }}</x-primary-button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>
    </div>
</x-app-layout>
