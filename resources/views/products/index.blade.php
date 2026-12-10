@extends('layouts.app')

@section('title', 'Products')

@section('content')
<div class="space-y-4"
     x-data="{
         selectedItems: [],
         selectAll: false,
         toggleSelectAll() {
             this.selectedItems = this.selectAll ? [{{ $products->pluck('id')->join(',') }}] : [];
         }
     }">

    <!-- Top Action Bar (On Page Background): Title, Search Pill, and Add Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-1">
        <div>
            <h1 class="text-2xl sm:text-[28px] font-bold text-slate-900 tracking-tight">Products</h1>
        </div>

        <div class="flex items-center gap-3">
            <!-- Search Product Pill Matching Exact Screenshot -->
            <form method="GET" action="{{ route('products.index') }}" class="relative w-full sm:w-72 md:w-80">
                @if(request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                @if(request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if(request()->filled('dir'))
                    <input type="hidden" name="dir" value="{{ request('dir') }}">
                @endif
                <span class="material-icons-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ request('q', request('search')) }}"
                    placeholder="Search product"
                    class="w-full pl-11 pr-5 py-2.5 bg-white border border-slate-200/90 rounded-full text-sm text-slate-800 placeholder-slate-400 shadow-2xs focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 transition"
                >
            </form>

            <!-- + Add Button Matching Screenshot -->
            @fullAccess('PRODUCT')
            <a
                href="{{ route('products.create') }}"
                class="px-6 py-2.5 bg-[#4f46e5] hover:bg-[#4338ca] text-white rounded-full text-sm font-semibold flex items-center justify-center gap-1.5 shadow-xs transition-colors shrink-0 cursor-pointer whitespace-nowrap"
            >
                <span class="material-icons text-base font-bold leading-none">add</span>
                <span>Add</span>
            </a>
            @endfullAccess
        </div>
    </div>


    <!-- Standalone White Table Card -->
    <div class="bg-white rounded-xl shadow-xs border border-slate-200/70 overflow-hidden min-h-[calc(100vh-210px)] flex flex-col justify-between">
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/60 border-b border-slate-100 text-slate-800 text-xs sm:text-sm font-semibold select-none">
                        <th scope="col" class="py-4 px-6 w-14 text-left">
                            <input
                                type="checkbox"
                                x-model="selectAll"
                                @change="toggleSelectAll()"
                                class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-0 cursor-pointer"
                            >
                        </th>
                        @include('partials.bulk-actions-th', [
                            'var' => 'selectedItems',
                            'label' => 'Name',
                            'class' => 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm w-3/5',
                            'action' => route('products.bulk-destroy'),
                            'allowed' => auth()->user()?->hasPermission('PRODUCT', 'FULL') ?? false,
                            'sortField' => 'name',
                            'currentSort' => $sort ?? 'name',
                            'currentDir' => $dir ?? 'asc',
                        ])
                        @php
                            $isSymSorted = ($sort ?? 'name') === 'symbol';
                            $nextSymDir = ($isSymSorted && ($dir ?? 'asc') === 'asc') ? 'desc' : 'asc';
                            $symHref = request()->fullUrlWithQuery(['sort' => 'symbol', 'dir' => $nextSymDir, 'page' => 1]);
                        @endphp
                        <th scope="col" class="py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm">
                            <a href="{{ $symHref }}" class="inline-flex items-center gap-1 group hover:text-indigo-600 transition-colors">
                                <span>Symbol</span>
                                <span class="material-icons text-sm leading-none {{ $isSymSorted ? 'text-indigo-600' : 'text-slate-400 opacity-0 group-hover:opacity-100' }} transition-opacity">
                                    {{ ($isSymSorted && ($dir ?? 'asc') === 'desc') ? 'arrow_downward' : 'arrow_upward' }}
                                </span>
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody class="text-xs sm:text-sm">
                    @forelse($products as $product)
                        <tr
                            onclick="if(!event.target.closest('input')) window.location='{{ route('products.show', $product->id) }}'"
                            :class="{ 'bg-slate-50/90': selectedItems.includes({{ $product->id }}) }"
                            class="hover:bg-slate-50/70 transition-colors cursor-pointer group"
                        >
                            <td class="py-5 px-6 w-14 text-left" onclick="event.stopPropagation()">
                                <input
                                    type="checkbox"
                                    :value="{{ $product->id }}"
                                    x-model="selectedItems"
                                    class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-0 cursor-pointer"
                                >
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                <a href="{{ route('products.show', $product->id) }}" class="hover:text-indigo-600 transition">
                                    {{ $product->name }}
                                </a>
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                {{ $product->symbol ?? $product->chemicalFormula ?? $product->code ?? '' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-16 text-center text-slate-400 text-sm">
                                There are no products!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Bottom Pagination Matching Material UI DataGrid -->
        @if($products->total() > 0)
            <div class="px-6 py-3.5 border-t border-slate-100">
                @include('partials.pagination', ['paginator' => $products])
            </div>
        @endif
    </div>

</div>
@endsection
