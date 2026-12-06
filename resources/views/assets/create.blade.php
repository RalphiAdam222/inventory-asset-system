<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tambah Aset') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 mb-4">Kode aset (AST-0001, AST-0002, …) dibuat otomatis oleh sistem.</p>
                <form method="POST" action="{{ route('assets.store') }}" class="space-y-4">
                    @csrf
                    @include('assets._form', ['asset' => null])
                    <div class="flex gap-2 pt-2">
                        <x-primary-button>{{ __('Simpan Aset') }}</x-primary-button>
                        <a href="{{ route('assets.index') }}" class="px-4 py-2 text-gray-600 hover:underline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
