@php
    $isEdit = isset($product);
    $specs = $isEdit ? ($product->specifications ?? []) : [];
    $certsString = isset($specs['certifications']) && is_array($specs['certifications'])
        ? implode(', ', $specs['certifications'])
        : 'Rainforest Alliance, Fairtrade';
@endphp

@if ($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-xl mb-5 text-xs">
        <p class="font-bold mb-1">Periksa kembali input Anda:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <!-- Nama Produk -->
    <div class="md:col-span-2">
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Produk Komoditas <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required
               placeholder="Contoh: Aceh Gayo Grade 1 Specialty Green Coffee"
               class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
    </div>

    <!-- Kategori -->
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Komoditas <span class="text-red-500">*</span></label>
        <select name="category_id" required
                class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
    </div>

    <!-- Negara Asal -->
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Negara Asal Perkebunan <span class="text-red-500">*</span></label>
        <select name="origin_country_id" id="origin_country_id" required onchange="updateOriginPortsPreview()"
                class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            <option value="">-- Pilih Negara --</option>
            @foreach($countries as $country)
                <option value="{{ $country->id }}" {{ old('origin_country_id', $product->origin_country_id ?? '') == $country->id ? 'selected' : '' }}>
                    {{ $country->name }} ({{ $country->code }})
                </option>
            @endforeach
        </select>
        <div id="origin-ports-preview" class="mt-2 p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-900 hidden">
            <div class="font-bold flex items-center gap-1">
                <span>🔒</span>
                <span>Pelabuhan Muat (Origin) Terkunci untuk Negara Ini:</span>
            </div>
            <div id="origin-ports-list" class="mt-1 text-sky-700 font-medium"></div>
        </div>
    </div>

    <script>
        const portsByCountry = @json($portsByCountry ?? []);
        function updateOriginPortsPreview() {
            const sel = document.getElementById('origin_country_id');
            const box = document.getElementById('origin-ports-preview');
            const list = document.getElementById('origin-ports-list');
            const info = portsByCountry[sel.value];
            if (info && info.ports && info.ports.length > 0) {
                list.textContent = info.ports.join(' • ');
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }
        document.addEventListener('DOMContentLoaded', updateOriginPortsPreview);
    </script>

    <!-- Grade -->
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Grade / Kualitas Mutu <span class="text-red-500">*</span></label>
        <input type="text" name="grade" value="{{ old('grade', $product->grade ?? 'Grade 1') }}" required
               placeholder="Contoh: Specialty Grade 1 (Q-Score 88+)"
               class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
    </div>

    <!-- Status Produk -->
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Ketersediaan <span class="text-red-500">*</span></label>
        <select name="product_status" required
                class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            @foreach(['Available', 'Low Stock', 'Reserved', 'Out of Stock'] as $st)
                <option value="{{ $st }}" {{ old('product_status', $product->product_status ?? 'Available') === $st ? 'selected' : '' }}>
                    {{ $st }}
                </option>
            @endforeach
        </select>
    </div>

    <!-- Harga FOB -->
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Harga FOB (USD) <span class="text-red-500">*</span></label>
        <input type="number" step="0.01" min="1" name="price" value="{{ old('price', $product->price ?? '5000.00') }}" required
               class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono">
    </div>

    <!-- Stok & Unit -->
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Stok Siap Muat <span class="text-red-500">*</span></label>
            <input type="number" step="0.01" min="0" name="stock_availability" value="{{ old('stock_availability', $product->stock_availability ?? '500') }}" required
                   class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Satuan <span class="text-red-500">*</span></label>
            <select name="unit" required
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
                @foreach(['MT', 'KG', 'Bags'] as $u)
                    <option value="{{ $u }}" {{ old('unit', $product->unit ?? 'MT') === $u ? 'selected' : '' }}>{{ $u }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Deskripsi -->
    <div class="md:col-span-2">
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Produk</label>
        <textarea name="description" rows="3"
                  placeholder="Jelaskan profil rasa, proses pasca-panen, dan asal daerah komoditas..."
                  class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">{{ old('description', $product->description ?? '') }}</textarea>
    </div>

    <!-- Spesifikasi Mutu -->
    <div class="md:col-span-2 p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
        <h3 class="text-xs font-black uppercase text-slate-700 tracking-wider">Spesifikasi Teknis Laboratorium</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kadar Air (Moisture)</label>
                <input type="text" name="moisture" value="{{ old('moisture', $specs['moisture'] ?? '11.5%') }}"
                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tingkat Kecacatan (Defect)</label>
                <input type="text" name="defect_rate" value="{{ old('defect_rate', $specs['defect_rate'] ?? '2.5%') }}"
                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Ukuran Biji (Screen Size)</label>
                <input type="text" name="screen_size" value="{{ old('screen_size', $specs['screen_size'] ?? '18/19') }}"
                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg">
            </div>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Sertifikasi (pisahkan dengan koma)</label>
            <input type="text" name="certifications" value="{{ old('certifications', $certsString) }}"
                   placeholder="Rainforest Alliance, Fairtrade, USDA Organic"
                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg">
        </div>
    </div>

    <!-- Featured Toggle -->
    <div class="md:col-span-2 flex items-center gap-2 pt-1">
        <input type="checkbox" id="is_featured" name="is_featured" value="1"
               {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}
               class="w-4 h-4 text-amber-600 border-slate-300 rounded focus:ring-amber-500">
        <label for="is_featured" class="text-xs font-bold text-slate-700 cursor-pointer">
            Tampilkan sebagai Komoditas Unggulan (Featured) di Katalog
        </label>
    </div>
</div>
