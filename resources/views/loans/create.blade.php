<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Buat Peminjaman') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if ($errors->any())
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <ul class="list-disc ps-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('loans.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="asset_id" :value="__('Aset')" />
                        <select id="asset_id" name="asset_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">— Pilih aset —</option>
                            @foreach ($assets as $asset)
                                <option value="{{ $asset->id }}" @selected(old('asset_id', $selectedAssetId) == $asset->id)>
                                    {{ $asset->asset_code }} — {{ $asset->name }} (tersedia {{ $asset->availableQuantity() }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="borrower_id" :value="__('Peminjam')" />
                        <select id="borrower_id" name="borrower_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">— Pilih peminjam —</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(old('borrower_id', auth()->id()) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('borrower_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="loan_date" :value="__('Tanggal Pinjam')" />
                        <x-text-input id="loan_date" name="loan_date" type="date" class="block mt-1 w-full" :value="old('loan_date', now()->format('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('loan_date')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="expected_return_date" :value="__('Tanggal Kembali yang Dijanjikan')" />
                        <x-text-input id="expected_return_date" name="expected_return_date" type="date" class="block mt-1 w-full" :value="old('expected_return_date', now()->addDays(7)->format('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('expected_return_date')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="notes" :value="__('Catatan')" />
                        <textarea id="notes" name="notes" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="flex gap-2 pt-2">
                        <x-primary-button>{{ __('Simpan Peminjaman') }}</x-primary-button>
                        <a href="{{ route('loans.index') }}" class="px-4 py-2 text-gray-600 hover:underline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
