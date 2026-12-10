@extends('layouts.app')

@section('title', ($currency ? $currency->name : 'New Currency') . ' - Currency Detail')

@section('content')
<div class="space-y-6" x-data="currencyFormPage()">
    <!-- Top Header: Back Link, Title, Subtitle, Remove & Save Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div>
            <a href="{{ route('settings.currencies') }}" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-slate-900 text-xs font-semibold transition-colors select-none">
                <span class="material-icons-outlined text-base">arrow_back</span>
                <span>Currencies</span>
            </a>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 mt-1.5 tracking-tight">
                {{ $currency ? $currency->name : 'New Currency' }}
            </h1>
            <div class="text-xs text-slate-500 mt-0.5 font-normal">Currency Detail</div>
        </div>

        <div class="flex items-center gap-3">
            @fullAccess('SYSTEM_SETTINGS')
            @if($currency)
            <!-- Remove Button -->
            <form action="{{ route('settings.currencies.destroy', $currency->id) }}" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="bg-[#4f46e5] hover:bg-[#4338ca] text-white px-5 py-2 rounded-full text-xs font-semibold shadow-xs transition cursor-pointer select-none flex items-center gap-1.5">
                    <span class="material-icons-outlined text-base leading-none">delete</span>
                    <span>Remove</span>
                </button>
            </form>
            @endif

            <!-- Save Button -->
            <button type="submit" 
                    form="currencyForm" 
                    :class="canSave ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white shadow-xs cursor-pointer' : 'bg-[#4f46e5]/60 hover:bg-[#4f46e5] text-white cursor-pointer'"
                    class="px-6 py-2 rounded-full text-xs font-semibold transition select-none">
                Save
            </button>
            @else
            <span class="px-5 py-2 rounded-full text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200">
                Read Only
            </span>
            @endfullAccess
        </div>
    </div>

    @if(isset($errors) && $errors->any())
        <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-xs font-medium">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- FusePageCarded Card Container -->
    <div class="bg-white rounded-t-2xl shadow-xs border border-slate-200/80 min-h-[calc(100vh-220px)]">
        <!-- Navigation Tabs: 'Basic Info' -->
        <div class="border-b border-slate-200 px-6 pt-3 flex items-center">
            <div class="border-b-2 border-indigo-600 text-indigo-600 font-semibold text-xs pb-3 inline-block select-none cursor-pointer">
                Basic Info
            </div>
        </div>

        <!-- Form Content -->
        <div class="p-6 sm:p-8 max-w-4xl">
            <form id="currencyForm" 
                  method="POST" 
                  action="{{ $currency ? route('settings.currencies.update', $currency->id) : route('settings.currencies.store') }}" 
                  novalidate
                  @submit="handleSubmit($event)"
                  class="space-y-6">
                @csrf
                @if($currency)
                    @method('PUT')
                @endif

                <!-- Field 1: Name * -->
                <div>
                    <div :class="errors.name ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.name ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Name *
                        </label>
                        <input type="text" 
                               name="name" 
                               id="name"
                               x-model="name"
                               @input="handleLettersInput($event, 'name')"
                               @blur="touch('name')"
                               placeholder="Pound"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 2: Abbreviation * -->
                <div>
                    <div :class="errors.description ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.description ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Abbreviation *
                        </label>
                        <input type="text" 
                               name="description" 
                               id="description"
                               x-model="description"
                               @input="handleAlphaInput($event, 'description')"
                               @blur="touch('description')"
                               placeholder="GBP"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none uppercase">
                    </div>
                    <p x-show="errors.description" x-text="errors.description" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 3: Symbol * -->
                <div>
                    <div :class="errors.symbol ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.symbol ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Symbol *
                        </label>
                        <input type="text" 
                               name="symbol" 
                               id="symbol"
                               x-model="symbol"
                               @input="handleNoDigitsInput($event, 'symbol')"
                               @blur="touch('symbol')"
                               placeholder="£"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.symbol" x-text="errors.symbol" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 4: HTML encode Symbol * -->
                <div>
                    <div :class="errors.encodeHtmlSymbol ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.encodeHtmlSymbol ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            HTML encode Symbol *
                        </label>
                        <input type="text" 
                               name="encode_html_symbol" 
                               id="encode_html_symbol"
                               x-model="encodeHtmlSymbol"
                               @input="touch('encodeHtmlSymbol')"
                               @blur="touch('encodeHtmlSymbol')"
                               placeholder="&#163;"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.encodeHtmlSymbol" x-text="errors.encodeHtmlSymbol" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function currencyFormPage() {
    return {
        name: @json(old('name', $currency->name ?? '')),
        description: @json(old('description', old('code', $currency->description ?? ''))),
        symbol: @json(old('symbol', $currency->symbol ?? '')),
        encodeHtmlSymbol: @json(old('encode_html_symbol', $currency->encode_html_symbol ?? '')),
        touched: {},
        errors: {},
        handleLettersInput(event, field) {
            const cleaned = (event.target.value || '').replace(/[0-9]/g, '');
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this[field] = cleaned;
            this.touch(field);
        },
        handleAlphaInput(event, field) {
            const cleaned = (event.target.value || '').replace(/[^A-Za-z]/g, '').toUpperCase();
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this[field] = cleaned;
            this.touch(field);
        },
        handleNoDigitsInput(event, field) {
            const cleaned = (event.target.value || '').replace(/[0-9]/g, '');
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this[field] = cleaned;
            this.touch(field);
        },
        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            if (field === 'name') {
                const v = (this.name || '').trim();
                if (!v) this.errors.name = 'You must enter a currency name';
                else if (/[0-9]/.test(v) || !/^[A-Za-z\s\-'.()]+$/.test(v)) this.errors.name = 'The currency name must contain only letters (no numbers)';
                else if (v.length < 2) this.errors.name = 'The currency name must be at least 2 characters';
                else delete this.errors.name;
            } else if (field === 'description') {
                const v = (this.description || '').trim();
                if (!v) this.errors.description = 'You must enter a currency description';
                else if (!/^[A-Za-z]+$/.test(v)) this.errors.description = 'The currency description must contain only letters (no numbers)';
                else if (v.length < 2) this.errors.description = 'The currency description must be at least 2 characters';
                else delete this.errors.description;
            } else if (field === 'symbol') {
                const v = (this.symbol || '').trim();
                if (!v) this.errors.symbol = 'You must enter a currency symbol';
                else if (/[0-9]/.test(v)) this.errors.symbol = 'The currency symbol must not contain numbers';
                else delete this.errors.symbol;
            } else if (field === 'encodeHtmlSymbol') {
                const v = (this.encodeHtmlSymbol || '').trim();
                if (!v) this.errors.encodeHtmlSymbol = 'You must enter an HTML encode symbol';
                else delete this.errors.encodeHtmlSymbol;
            }
        },
        validateAll() {
            ['name', 'description', 'symbol', 'encodeHtmlSymbol'].forEach((f) => {
                this.touched[f] = true;
                this.validateField(f);
            });
            return Object.keys(this.errors).length === 0;
        },
        get canSave() {
            return (this.name || '').trim().length >= 2 &&
                   /^[A-Za-z\s\-'.()]+$/.test((this.name || '').trim()) &&
                   /^[A-Za-z]{2,}$/.test((this.description || '').trim()) &&
                   (this.symbol || '').trim() !== '' &&
                   !/[0-9]/.test(this.symbol || '') &&
                   (this.encodeHtmlSymbol || '').trim() !== '';
        },
        handleSubmit(event) {
            if (!this.validateAll()) {
                event.preventDefault();
                const idMap = {
                    name: 'name',
                    description: 'description',
                    symbol: 'symbol',
                    encodeHtmlSymbol: 'encode_html_symbol',
                };
                const firstKey = Object.keys(idMap).find((k) => this.errors[k]);
                this.$nextTick(() => {
                    if (firstKey) {
                        const el = document.getElementById(idMap[firstKey]);
                        if (el) el.focus();
                    }
                    if (firstKey && window.showToast) {
                        window.showToast(this.errors[firstKey], 'error');
                    }
                });
            }
        },
    };
}
</script>
@endpush
