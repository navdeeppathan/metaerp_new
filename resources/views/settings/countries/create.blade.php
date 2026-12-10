@extends('layouts.app')

@section('title', ($country ? $country->name : 'New Country') . ' - Country Detail')

@section('content')
<div class="space-y-6" x-data="countryFormPage()">

    <!-- Top Header: Back Link, Title, Subtitle, Remove & Save Buttons (Matching Screenshot) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div>
            <a href="{{ route('settings.countries') }}" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-slate-900 text-xs font-semibold transition-colors select-none">
                <span class="material-icons-outlined text-base">arrow_back</span>
                <span>Countries</span>
            </a>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 mt-1.5 tracking-tight">
                {{ $country ? $country->name : 'New Country' }}
            </h1>
            <div class="text-xs text-slate-500 mt-0.5 font-normal">Country Detail</div>
        </div>

        <div class="flex items-center gap-3">
            @fullAccess('SYSTEM_SETTINGS')
            @if($country)
            <!-- Remove Button with Trash Icon Matching Screenshot -->
            <form action="{{ route('settings.countries.destroy', $country->id) }}" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="bg-[#4f46e5] hover:bg-[#4338ca] text-white px-5 py-2 rounded-full text-xs font-semibold shadow-xs transition cursor-pointer select-none flex items-center gap-1.5">
                    <span class="material-icons-outlined text-base leading-none">delete</span>
                    <span>Remove</span>
                </button>
            </form>
            @endif

            <!-- Save Button Matching Screenshot -->
            <button type="submit" 
                    form="countryForm" 
                    :class="isFormValid ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white shadow-xs cursor-pointer' : 'bg-[#4f46e5]/60 hover:bg-[#4f46e5] text-white cursor-pointer'"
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

    <!-- FusePageCarded Card Container Matching Screenshot -->
    <div class="bg-white rounded-t-2xl shadow-xs border border-slate-200/80 min-h-[calc(100vh-220px)]">
        <!-- Navigation Tabs: 'Basic Info' -->
        <div class="border-b border-slate-200 px-6 pt-3 flex items-center">
            <div class="border-b-2 border-indigo-600 text-indigo-600 font-semibold text-xs pb-3 inline-block select-none cursor-pointer">
                Basic Info
            </div>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="mx-6 mt-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-xs font-medium">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Content Inside Card -->
        <div class="p-6 sm:p-8 max-w-4xl">
            <form id="countryForm" 
                  method="POST" 
                  action="{{ $country ? route('settings.countries.update', $country->id) : route('settings.countries.store') }}" 
                  novalidate
                  @submit="handleSubmit($event)"
                  class="space-y-6">
                @csrf
                @if($country)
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
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 2: Abbreviation 2 -->
                <div>
                    <div :class="errors.alpha2 ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.alpha2 ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Abbreviation 2
                        </label>
                        <input type="text" 
                               name="alpha2" 
                               id="alpha2"
                               maxlength="2"
                               x-model="alpha2"
                               @input="handleAlphaInput($event, 'alpha2', 2)"
                               @blur="touch('alpha2')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none uppercase">
                    </div>
                    <p x-show="errors.alpha2" x-text="errors.alpha2" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 3: Abbreviation 3 -->
                <div>
                    <div :class="errors.alpha3 ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.alpha3 ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Abbreviation 3
                        </label>
                        <input type="text" 
                               name="alpha3" 
                               id="alpha3"
                               maxlength="3"
                               x-model="alpha3"
                               @input="handleAlphaInput($event, 'alpha3', 3)"
                               @blur="touch('alpha3')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none uppercase">
                    </div>
                    <p x-show="errors.alpha3" x-text="errors.alpha3" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 4: Region * -->
                <div>
                    <div :class="errors.region ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.region ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Region *
                        </label>
                        <input type="text" 
                               name="region" 
                               id="region"
                               x-model="region"
                               @input="handleLettersInput($event, 'region')"
                               @blur="touch('region')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.region" x-text="errors.region" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>

                <!-- Field 5: VAT Tax * -->
                <div>
                    <div :class="errors.vat ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.vat ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            VAT Tax *
                        </label>
                        <input type="number" 
                               step="any"
                               min="0"
                               name="vat" 
                               id="vat"
                               x-model="vat"
                               @input="touch('vat')"
                               @blur="touch('vat')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.vat" x-text="errors.vat" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function countryFormPage() {
    return {
        name: @json(old('name', $country->name ?? '')),
        alpha2: @json(old('alpha2', $country->alpha2 ?? '')),
        alpha3: @json(old('alpha3', $country->alpha3 ?? '')),
        region: @json(old('region', $country->region ?? '')),
        vat: @json((string) old('vat', $country ? ($country->vat ?? '') : '')),
        touched: {},
        errors: {},
        handleLettersInput(event, field) {
            const cleaned = (event.target.value || '').replace(/[0-9]/g, '');
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this[field] = cleaned;
            this.touch(field);
        },
        handleAlphaInput(event, field, maxLen) {
            const cleaned = (event.target.value || '').replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, maxLen);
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
                if (!v) this.errors.name = 'You must enter a country name';
                else if (/[0-9]/.test(v) || !/^[A-Za-z\s\-'.()]+$/.test(v)) this.errors.name = 'The country name must contain only letters (no numbers)';
                else if (v.length < 2) this.errors.name = 'The country name must be at least 2 characters';
                else delete this.errors.name;
            } else if (field === 'alpha2') {
                const v = (this.alpha2 || '').trim();
                if (v.length > 0 && !/^[A-Za-z]{2}$/.test(v)) this.errors.alpha2 = 'Abbreviation 2 must be 2 letters';
                else delete this.errors.alpha2;
            } else if (field === 'alpha3') {
                const v = (this.alpha3 || '').trim();
                if (v.length > 0 && !/^[A-Za-z]{3}$/.test(v)) this.errors.alpha3 = 'Abbreviation 3 must be 3 letters';
                else delete this.errors.alpha3;
            } else if (field === 'region') {
                const v = (this.region || '').trim();
                if (!v) this.errors.region = 'You must enter a region';
                else if (/[0-9]/.test(v) || !/^[A-Za-z\s\-]+$/.test(v)) this.errors.region = 'The region must contain only letters (no numbers)';
                else if (v.length < 3) this.errors.region = 'The region must be at least 3 characters';
                else delete this.errors.region;
            } else if (field === 'vat') {
                const v = String(this.vat ?? '').trim();
                if (!v) this.errors.vat = 'You must enter a VAT';
                else if (isNaN(Number(v)) || Number(v) < 0) this.errors.vat = 'VAT must be a valid number';
                else delete this.errors.vat;
            }
        },
        validateAll() {
            ['name', 'alpha2', 'alpha3', 'region', 'vat'].forEach((f) => {
                this.touched[f] = true;
                this.validateField(f);
            });
            return Object.keys(this.errors).length === 0;
        },
        get isFormValid() {
            return (this.name || '').trim().length >= 2 &&
                   /^[A-Za-z\s\-'.()]+$/.test((this.name || '').trim()) &&
                   ((this.alpha2 || '').trim() === '' || /^[A-Za-z]{2}$/.test((this.alpha2 || '').trim())) &&
                   ((this.alpha3 || '').trim() === '' || /^[A-Za-z]{3}$/.test((this.alpha3 || '').trim())) &&
                   (this.region || '').trim().length >= 3 &&
                   /^[A-Za-z\s\-]+$/.test((this.region || '').trim()) &&
                   String(this.vat ?? '').trim() !== '' &&
                   !isNaN(Number(this.vat));
        },
        handleSubmit(event) {
            if (!this.validateAll()) {
                event.preventDefault();
                const firstKey = ['name', 'alpha2', 'alpha3', 'region', 'vat'].find((k) => this.errors[k]);
                this.$nextTick(() => {
                    if (firstKey) {
                        const el = document.getElementById(firstKey);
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
@endsection
