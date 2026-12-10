@extends('layouts.app')

@section('title', 'Meta Group')

@section('content')
<div class="space-y-4"
     x-data="{
         selectedItems: [],
         selectAll: false,
         toggleSelectAll() {
             this.selectedItems = this.selectAll ? [{{ $companies->pluck('id')->join(',') }}] : [];
         }
     }">

    <!-- Top Action Bar (On Page Background): Title, Search Pill, and Add Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-1">
        <div>
            <h1 class="text-2xl sm:text-[28px] font-bold text-slate-900 tracking-tight">Meta Group</h1>
        </div>

        <div class="flex items-center gap-3">
            <!-- Search Pill Matching Exact Screenshot -->
            <form method="GET" action="{{ route('companies.index') }}" class="relative w-full sm:w-72 md:w-80">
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
                    placeholder="Search company"
                    class="w-full pl-11 pr-5 py-2.5 bg-white border border-slate-200/90 rounded-full text-sm text-slate-800 placeholder-slate-400 shadow-2xs focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 transition"
                >
            </form>

            <!-- + Add Button Matching Screenshot -->
            @fullAccess('COMPANY')
            <a
                href="{{ route('companies.create') }}"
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
                            'action' => route('companies.bulk-destroy'),
                            'allowed' => auth()->user()?->hasPermission('COMPANY', 'FULL') ?? false,
                            'sortField' => 'name',
                            'currentSort' => $sort ?? 'name',
                            'currentDir' => $dir ?? 'asc',
                        ])
                        @php
                            $companySortCols = [
                                ['field' => 'code', 'label' => 'Code'],
                                ['field' => 'vat', 'label' => 'VAT'],
                                ['field' => 'company_number', 'label' => 'Company Number'],
                                ['field' => 'phone_number', 'label' => 'Phone Number'],
                            ];
                            $activeSort = $sort ?? 'name';
                            $activeDir = $dir ?? 'asc';
                        @endphp
                        @foreach($companySortCols as $col)
                            @php
                                $isColSorted = $activeSort === $col['field'];
                                $nextColDir = ($isColSorted && $activeDir === 'asc') ? 'desc' : 'asc';
                                $colHref = request()->fullUrlWithQuery(['sort' => $col['field'], 'dir' => $nextColDir, 'page' => 1]);
                            @endphp
                            <th scope="col" class="py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm">
                                <a href="{{ $colHref }}" class="inline-flex items-center gap-1 group hover:text-indigo-600 transition-colors">
                                    <span>{{ $col['label'] }}</span>
                                    <span class="material-icons text-sm leading-none {{ $isColSorted ? 'text-indigo-600' : 'text-slate-400 opacity-0 group-hover:opacity-100' }} transition-opacity">
                                        {{ ($isColSorted && $activeDir === 'desc') ? 'arrow_downward' : 'arrow_upward' }}
                                    </span>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="text-xs sm:text-sm">
                    @forelse($companies as $company)
                        <tr
                            onclick="if(!event.target.closest('input')) window.location='{{ route('companies.show', $company->id) }}'"
                            :class="{ 'bg-slate-50/90': selectedItems.includes({{ $company->id }}) }"
                            class="hover:bg-slate-50/70 transition-colors cursor-pointer group"
                        >
                            <td class="py-5 px-6 w-14 text-left" onclick="event.stopPropagation()">
                                <input
                                    type="checkbox"
                                    :value="{{ $company->id }}"
                                    x-model="selectedItems"
                                    class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-0 cursor-pointer"
                                >
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                <a href="{{ route('companies.show', $company->id) }}" class="hover:text-indigo-600 transition">
                                    {{ $company->name }}
                                </a>
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                {{ $company->code }}
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                {{ $company->vatNumber ?? $company->vat_number }}
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                {{ $company->companyNumber ?? $company->company_number }}
                            </td>
                            <td class="py-5 px-6 text-slate-800 font-normal">
                                {{ $company->phoneNumber ?? $company->phone_number }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center text-slate-400 text-sm">
                                There are no companies!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Bottom Pagination Matching Material UI DataGrid -->
        @if($companies->total() > 0)
            <div class="px-6 py-3.5 border-t border-slate-100">
                @include('partials.pagination', ['paginator' => $companies])
            </div>
        @endif
    </div>

</div>
@endsection
