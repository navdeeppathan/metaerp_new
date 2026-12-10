@php
    $varName = $var ?? 'selectedItems';
    $colLabel = $label ?? 'Name';
    $thClass = $class ?? 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm';
    $canDelete = $allowed ?? true;
    $hasSort = !empty($sortField);
    $isSorted = $hasSort && (($currentSort ?? '') === $sortField);
    $nextDir = ($isSorted && ($currentDir ?? 'asc') === 'asc') ? 'desc' : 'asc';
    $sortHref = $hasSort ? request()->fullUrlWithQuery(['sort' => $sortField, 'dir' => $nextDir, 'page' => 1]) : '#';
@endphp

<th scope="col" class="{{ $thClass }} relative" x-data="{ bulkMenuOpen: false }">
    <template x-if="!{{ $varName }} || {{ $varName }}.length === 0">
        @if($hasSort)
            <a href="{{ $sortHref }}" class="inline-flex items-center gap-1 group hover:text-indigo-600 transition-colors">
                <span>{{ $colLabel }}</span>
                <span class="material-icons text-sm leading-none {{ $isSorted ? 'text-indigo-600' : 'text-slate-400 opacity-0 group-hover:opacity-100' }} transition-opacity">
                    {{ ($isSorted && ($currentDir ?? 'asc') === 'desc') ? 'arrow_downward' : 'arrow_upward' }}
                </span>
            </a>
        @else
            <span>{{ $colLabel }}</span>
        @endif
    </template>

    <template x-if="{{ $varName }} && {{ $varName }}.length > 0">
        <div class="inline-flex items-center relative" @click.away="bulkMenuOpen = false">
            <button
                type="button"
                @click="bulkMenuOpen = !bulkMenuOpen"
                class="w-8 h-8 rounded-full hover:bg-slate-200/70 text-slate-600 flex items-center justify-center transition-colors cursor-pointer"
                title="Actions"
            >
                <span class="material-icons text-xl leading-none">more_horiz</span>
            </button>

            <div
                x-show="bulkMenuOpen"
                x-cloak
                x-transition
                class="absolute left-0 top-9 w-36 bg-white rounded-xl shadow-lg border border-slate-100 py-1.5 z-40"
            >
                @if($canDelete)
                    <form method="POST" action="{{ $action }}" class="m-0" @submit.prevent="bulkMenuOpen = false; window.confirmDelete($el, 'Do you want to delete?', 'Confirmation')">
                        @csrf
                        <template x-for="id in {{ $varName }}" :key="id">
                            <input type="hidden" name="ids[]" :value="id">
                        </template>
                        <button
                            type="submit"
                            class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-rose-600 transition-colors cursor-pointer text-left"
                        >
                            <span class="material-icons-outlined text-base text-slate-500">delete</span>
                            <span>Remove</span>
                        </button>
                    </form>
                @else
                    <div class="px-4 py-2 text-xs text-slate-400">Read Only</div>
                @endif
            </div>
        </div>
    </template>
</th>
