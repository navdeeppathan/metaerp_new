@php
    $varName = $var ?? 'selectedItems';
    $colLabel = $label ?? 'Name';
    $thClass = $class ?? 'py-4 px-6 font-semibold text-slate-800 text-xs sm:text-sm';
    $canDelete = $allowed ?? true;
@endphp

<th scope="col" class="{{ $thClass }} relative" x-data="{ bulkMenuOpen: false }">
    <template x-if="!{{ $varName }} || {{ $varName }}.length === 0">
        <span>{{ $colLabel }}</span>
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
                    <form method="POST" action="{{ $action }}" class="m-0" @submit="if (!confirm('Remove selected items?')) { $event.preventDefault(); }">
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
