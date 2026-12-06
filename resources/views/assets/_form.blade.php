{{-- Form aset bersama untuk create & edit. Variabel: $asset (null saat create), $categories, $users, $action, $method --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <x-input-label for="category_id" :value="__('Kategori')" />
        <select id="category_id" name="category_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
            <option value="">— Pilih kategori —</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $asset?->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="name" :value="__('Nama Aset')" />
        <x-text-input id="name" name="name" type="text" class="block mt-1 w-full" :value="old('name', $asset?->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="brand" :value="__('Merek')" />
        <x-text-input id="brand" name="brand" type="text" class="block mt-1 w-full" :value="old('brand', $asset?->brand)" />
        <x-input-error :messages="$errors->get('brand')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="model" :value="__('Model')" />
        <x-text-input id="model" name="model" type="text" class="block mt-1 w-full" :value="old('model', $asset?->model)" />
        <x-input-error :messages="$errors->get('model')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="serial_number" :value="__('Nomor Serial (unik, boleh kosong)')" />
        <x-text-input id="serial_number" name="serial_number" type="text" class="block mt-1 w-full" :value="old('serial_number', $asset?->serial_number)" />
        <x-input-error :messages="$errors->get('serial_number')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="location" :value="__('Lokasi (mis. Ruang IT, Gudang, Lantai 2)')" />
        <x-text-input id="location" name="location" type="text" class="block mt-1 w-full" :value="old('location', $asset?->location)" />
        <x-input-error :messages="$errors->get('location')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="purchase_date" :value="__('Tanggal Beli')" />
        <x-text-input id="purchase_date" name="purchase_date" type="date" class="block mt-1 w-full" :value="old('purchase_date', $asset?->purchase_date?->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('purchase_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="purchase_price" :value="__('Harga Beli (Rp)')" />
        <x-text-input id="purchase_price" name="purchase_price" type="number" min="0" step="1" class="block mt-1 w-full" :value="old('purchase_price', $asset?->purchase_price)" />
        <x-input-error :messages="$errors->get('purchase_price')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="condition" :value="__('Kondisi')" />
        <select id="condition" name="condition" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
            @foreach (App\Models\Asset::CONDITIONS as $value => $label)
                <option value="{{ $value }}" @selected(old('condition', $asset?->condition ?? 'baik') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('condition')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="status" :value="__('Status')" />
        <select id="status" name="status" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
            @foreach (App\Models\Asset::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $asset?->status ?? 'tersedia') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="quantity" :value="__('Jumlah / Stok')" />
        <x-text-input id="quantity" name="quantity" type="number" min="1" class="block mt-1 w-full" :value="old('quantity', $asset?->quantity ?? 1)" required />
        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="assigned_to" :value="__('Ditugaskan ke (opsional)')" />
        <select id="assigned_to" name="assigned_to" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
            <option value="">— Tidak ditugaskan —</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(old('assigned_to', $asset?->assigned_to) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
    </div>
</div>
