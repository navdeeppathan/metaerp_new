@extends('layouts.app')

@section('title', 'Users - MetaERP')

@section('content')
<div class="space-y-4" x-data="{ search: '', showModal: false, selected: [], selectAll: false }">
    <!-- Header with Title, Search & Add Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <h1 class="text-2xl sm:text-[28px] font-bold text-slate-900 tracking-tight">
            Users
        </h1>

        <div class="flex items-center gap-3">
            <!-- Search User Pill Input -->
            <form method="GET" action="{{ route('users.index') }}" class="relative w-full sm:w-72 md:w-80">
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
                    placeholder="Search user"
                    class="w-full pl-11 pr-5 py-2.5 bg-white border border-slate-200/90 rounded-full text-sm text-slate-800 placeholder-slate-400 shadow-2xs focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 transition"
                >
            </form>

            <!-- Add User Pill Button -->
            @fullAccess('USERS')
            <a
                href="{{ route('users.create') }}"
                class="rounded-full bg-[#4f46e5] hover:bg-[#4338ca] text-white px-6 py-2.5 text-sm font-semibold flex items-center justify-center gap-1.5 shadow-xs transition-colors shrink-0 cursor-pointer whitespace-nowrap"
            >
                <span class="material-icons text-base font-bold leading-none">add</span>
                <span>Add</span>
            </a>
            @endfullAccess
        </div>
    </div>

    <!-- Users Table Card -->
    <div class="bg-white rounded-xl border border-slate-200/70 shadow-xs overflow-hidden min-h-[calc(100vh-210px)] flex flex-col justify-between">
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/60 border-b border-slate-100 text-slate-800 text-xs sm:text-sm font-semibold select-none">
                        <th class="py-4 px-6 w-14 text-left">
                            <input
                                type="checkbox"
                                x-model="selectAll"
                                @change="selected = selectAll ? [{{ $users->pluck('id')->join(',') }}] : []"
                                class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-0 cursor-pointer"
                            >
                        </th>
                        @include('partials.bulk-actions-th', [
                            'var' => 'selected',
                            'label' => 'Name',
                            'action' => route('users.bulk-destroy'),
                            'allowed' => auth()->user()?->hasPermission('USERS', 'FULL') ?? false,
                            'sortField' => 'name',
                            'currentSort' => $sort ?? 'name',
                            'currentDir' => $dir ?? 'asc',
                        ])
                        @php
                            $sortCols = [
                                ['field' => 'username', 'label' => 'Username', 'thClass' => 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm'],
                                ['field' => 'display_name', 'label' => 'Display Name', 'thClass' => 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm'],
                                ['field' => 'active', 'label' => 'Active', 'thClass' => 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm text-center w-28'],
                            ];
                            $activeSort = $sort ?? 'name';
                            $activeDir = $dir ?? 'asc';
                        @endphp
                        @foreach($sortCols as $col)
                            @php
                                $isColSorted = $activeSort === $col['field'];
                                $nextColDir = ($isColSorted && $activeDir === 'asc') ? 'desc' : 'asc';
                                $colHref = request()->fullUrlWithQuery(['sort' => $col['field'], 'dir' => $nextColDir, 'page' => 1]);
                            @endphp
                            <th class="{{ $col['thClass'] }}">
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
                    @forelse($users as $user)
                    <tr
                        class="hover:bg-slate-50/70 transition-colors cursor-pointer group"
                        :class="{ 'bg-slate-50/90': selected.includes({{ $user->id }}) }"
                        onclick="if (!event.target.closest('input')) window.location.href = '{{ route('users.show', $user->id) }}'"
                    >
                        <!-- Checkbox -->
                        <td class="py-5 px-6 w-14 text-left" onclick="event.stopPropagation()">
                            <input
                                type="checkbox"
                                :value="{{ $user->id }}"
                                x-model="selected"
                                class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-0 cursor-pointer"
                            >
                        </td>

                        <!-- Name with Avatar -->
                        <td class="py-5 px-6">
                            <div class="flex items-center gap-3">
                                <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-600 font-semibold text-xs flex items-center justify-center shrink-0 overflow-hidden">
                                    @if(!empty($user->photo_url))
                                        <img src="{{ $user->photo_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <span class="hidden w-full h-full items-center justify-center">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    @else
                                        <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    @endif
                                </div>
                                <span class="font-normal text-slate-800">
                                    {{ $user->name }}
                                </span>
                            </div>
                        </td>

                        <!-- Username -->
                        <td class="py-5 px-6 text-slate-800 font-normal">
                            {{ $user->username }}
                        </td>

                        <!-- Display Name -->
                        <td class="py-5 px-6 text-slate-800 font-normal">
                            {{ $user->displayName ?? $user->name }}
                        </td>

                        <!-- Active Status Icon -->
                        <td class="py-5 px-6 text-center">
                            @if($user->active)
                                <span class="material-icons text-emerald-500 text-lg leading-none inline-block align-middle" title="Active">
                                    check_circle_outline
                                </span>
                            @else
                                <span class="material-icons text-red-500 text-lg leading-none inline-block align-middle" title="Inactive">
                                    remove_circle_outline
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-16 text-center text-slate-400 text-sm">
                            No users found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->total() > 0)
            <div class="px-6 py-3.5 border-t border-slate-100">
                @include('partials.pagination', ['paginator' => $users])
            </div>
        @endif
    </div>
</div>
@endsection
