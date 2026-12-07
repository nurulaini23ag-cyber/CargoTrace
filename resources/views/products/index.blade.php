@extends('layouts.app')

@section('title', 'Manajemen Produk Komoditas — CargoTrace')

@section('content')
<div class="space-y-6">

    <!-- Top Header -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 rounded-2xl p-6 text-white shadow-xl border border-slate-700/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase tracking-wider">
                COMMODITY INVENTORY CRUD
            </span>
            <h1 class="text-2xl md:text-3xl font-black text-white mt-1">
                Manajemen Produk & Komoditas Ekspor
            </h1>
            <p class="text-xs text-slate-300 mt-0.5">
                Kelola katalog biji kopi & kakao internasional, atur harga FOB per Metrik Ton, stok, dan spesifikasi mutu.
            </p>
        </div>

        <a href="{{ route('products.create') }}"
           class="px-4 py-2.5 bg-amber-600 hover:bg-amber-500 text-white font-black text-xs rounded-xl shadow-lg transition flex items-center gap-1.5 shrink-0">
            <span>➕</span>
            <span>Tambah Produk Baru</span>
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <form action="{{ route('products.index') }}" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row gap-3 items-stretch md:items-center">
        <div class="relative flex-1">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari nama komoditas, grade, atau deskripsi..."
                   class="w-full pl-9 pr-4 py-2 text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            <span class="absolute left-3 top-2 text-slate-400 text-sm">🔍</span>
        </div>

        <select name="category_id" class="px-3 py-2 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>

        <select name="status" class="px-3 py-2 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500">
            <option value="">Semua Status</option>
            @foreach(['Available', 'Low Stock', 'Reserved', 'Out of Stock'] as $st)
                <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl transition">
                Filter
            </button>
            @if(request()->hasAny(['q', 'category_id', 'status']))
                <a href="{{ route('products.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Products Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-xs font-black uppercase text-slate-700 tracking-wider">Daftar Komoditas Terdaftar</h2>
            <span class="text-xs text-slate-500 font-bold">Total: {{ $products->total() }} Produk</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-slate-100 text-slate-600 font-bold uppercase text-[10px] border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Produk Komoditas</th>
                        <th class="py-3 px-4">Kategori & Asal</th>
                        <th class="py-3 px-4">Grade</th>
                        <th class="py-3 px-4 text-right">Harga FOB</th>
                        <th class="py-3 px-4 text-right">Stok</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        @php
                            $isCocoa = str_contains(strtolower($product->category->name ?? ''), 'cocoa') || str_contains(strtolower($product->category->name ?? ''), 'kakao');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-slate-900">{{ $product->name }}</span>
                                    @if($product->is_featured)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-black uppercase">★ Unggulan</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $product->slug }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isCocoa ? 'bg-amber-100 text-amber-900' : 'bg-orange-100 text-orange-900' }}">
                                    {{ $isCocoa ? '🍫' : '☕' }} {{ $product->category?->name ?? '-' }}
                                </span>
                                <div class="text-[11px] text-slate-600 mt-0.5 font-medium">
                                    {{ $product->originCountry?->name ?? 'Global' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">
                                {{ $product->grade }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900">
                                ${{ number_format($product->price, 2) }}
                                <span class="text-[10px] font-normal text-slate-400">/ {{ $product->unit }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-slate-700">
                                {{ number_format($product->stock_availability, 0) }} {{ $product->unit }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if($product->product_status === 'Available')
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">Available</span>
                                @elseif($product->product_status === 'Low Stock')
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">Low Stock</span>
                                @elseif($product->product_status === 'Reserved')
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-100 text-sky-800">Reserved</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-800">Out of Stock</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('catalog.show', $product->slug) }}"
                                       class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-lg transition" title="Lihat Pratinjau">
                                        👁️
                                    </a>
                                    <a href="{{ route('products.edit', $product->id) }}"
                                       class="px-2.5 py-1 bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs rounded-lg shadow-xs transition">
                                        ✏️ Edit
                                    </a>
                                    <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                                          data-confirm="Apakah Anda yakin ingin menghapus produk komoditas '{{ $product->name }}'?"
                                          data-confirm-title="Hapus Produk Komoditas"
                                          data-confirm-tone="danger"
                                          data-confirm-ok="Ya, Hapus Produk"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-lg shadow-xs transition">
                                            🗑️ Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <span class="text-4xl block mb-2">📦</span>
                                Belum ada produk komoditas yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $products->links() }}
        </div>
    </div>

</div>
@endsection
