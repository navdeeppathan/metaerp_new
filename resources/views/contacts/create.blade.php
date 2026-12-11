@extends('layouts.app')

@section('title', $contact->exists ? $contact->name : 'New Contact')

@section('content')
@php
    $initialAddresses = [];
    if ($contact->exists && $contact->addresses && $contact->addresses->count() > 0) {
        foreach ($contact->addresses as $a) {
            $rep = $a->representatives ? $a->representatives->first() : null;
            $initialAddresses[] = [
                'id' => $a->id,
                'addressName' => $a->address_name ?? $a->addressName ?? '',
                'addressLine1' => $a->address_line1 ?? $a->addressLine1 ?? '',
                'addressLine2' => $a->address_line2 ?? $a->addressLine2 ?? '',
                'country_id' => (string) ($a->country_id ?: $contact->country_id ?: ''),
                'state' => $a->state ?? '',
                'city' => $a->city ?? '',
                'postalCode' => $a->postal_code ?? $a->postalCode ?? '',
                'postalBox' => $a->postal_box ?? $a->postalBox ?? '',
                'forGoogleMapsSearch' => $a->for_google_maps_search ?? $a->forGoogleMapsSearch ?? '',
                'contact_person' => [
                    'name' => $rep->name ?? '',
                    'job_title' => $rep->job_title ?? '',
                    'email' => $rep->email ?? '',
                    'phone' => $rep->phone ?? '',
                    'phone2' => $rep->phone2 ?? '',
                    'mobile' => $rep->mobile ?? '',
                    'department' => $rep->department ?? '',
                ]
            ];
        }
    } else {
        $initialAddresses[] = [
            'id' => null,
            'addressName' => '',
            'addressLine1' => '',
            'addressLine2' => '',
            'country_id' => '',
            'state' => '',
            'city' => '',
            'postalCode' => '',
            'postalBox' => '',
            'forGoogleMapsSearch' => '',
            'contact_person' => [
                'name' => '',
                'job_title' => '',
                'email' => '',
                'phone' => '',
                'phone2' => '',
                'mobile' => '',
                'department' => '',
            ]
        ];
    }

    $initialBankAccounts = [];
    if ($contact->exists && $contact->bankAccounts && $contact->bankAccounts->count() > 0) {
        foreach ($contact->bankAccounts as $b) {
            $initialBankAccounts[] = [
                'id' => $b->id,
                'description' => $b->description ?? '',
                'name' => $b->name ?? '',
                'sortCode' => $b->sort_code ?? $b->sortCode ?? '',
                'accountNumber' => $b->account_number ?? $b->accountNumber ?? '',
                'iban' => $b->iban ?? '',
                'swift' => $b->swift ?? '',
            ];
        }
    } else {
        $initialBankAccounts[] = [
            'id' => null,
            'description' => '',
            'name' => '',
            'sortCode' => '',
            'accountNumber' => '',
            'iban' => '',
            'swift' => '',
        ];
    }
    $selectedCompanyId = old('companyId', $contact->company_id ?? '');
    $selectedTypeIds = old('type_id') ? [(int) old('type_id')] : ($contact->exists ? $contact->typeIds : []);
    $selectedTypeId = $selectedTypeIds[0] ?? '';
    $selectedLanguageId = old('language_id', $contact->language_id ?? ($languages->first()?->id ?? 1));
@endphp

<div
    class="space-y-4 max-w-7xl mx-auto pb-12"
    x-data="contactFormPage()"
>
    <!-- Back Link & Header -->
    <div>
        <a href="{{ route('contacts.index') }}" class="inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 text-sm font-medium transition-colors mb-3">
            <span class="material-icons-outlined text-base">arrow_back</span>
            <span>Contacts</span>
        </a>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0e1726] tracking-tight">
                    {{ $contact->exists ? $contact->name : 'New Contact' }}
                </h1>
                <p class="text-xs text-slate-500 font-normal mt-0.5">Contact Detail</p>
            </div>

            <!-- Top Actions -->
            <div class="flex items-center gap-3">
                <!-- Dynamic Permission Warning Pill (Matches React ContactForm.js checkIfCanSave) -->
                <div
                    x-show="selectedCompanyId !== '' && !canEditCompany"
                    x-cloak
                    class="inline-flex items-center gap-1.5 p-2 px-3 bg-red-50 border border-red-200/80 rounded-xl text-red-600 text-xs shadow-2xs"
                >
                    <span class="material-icons-outlined text-base text-red-500">error_outline</span>
                    <span>You don't have permission to edit for this company</span>
                </div>

                @if($contact->exists)
                    <!-- Remove Button with Trash Icon -->
                    <form id="delete-form" method="POST" action="{{ route('contacts.destroy', $contact->id) }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#4f46e5] hover:bg-[#4338ca] text-white text-sm font-semibold rounded-full shadow-xs transition-colors cursor-pointer"
                        >
                            <span class="material-icons-outlined text-base">delete</span>
                            <span>Remove</span>
                        </button>
                    </form>
                @endif

                <!-- Save Button -->
                @fullAccess('CONTACT')
                <button
                    type="submit"
                    form="contact-form"
                    :disabled="selectedCompanyId !== '' && !canEditCompany"
                    :class="(selectedCompanyId === '' || canEditCompany)
                        ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white cursor-pointer'
                        : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                    class="inline-flex items-center px-6 py-2 text-sm font-semibold rounded-full shadow-xs transition-colors"
                >
                    Save
                </button>
                @else
                <span class="inline-flex items-center px-5 py-2 bg-slate-100 text-slate-500 text-xs font-medium rounded-full border border-slate-200">
                    Read Only
                </span>
                @endfullAccess
            </div>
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

    <!-- Card Container -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-6">
        <!-- Tabs Row -->
        <div class="border-b border-slate-200 flex items-center gap-6 text-xs font-medium pb-px">
            <button
                type="button"
                @click="activeTab = 'basic-info'"
                :class="activeTab === 'basic-info' ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-2.5 -mb-[1px]' : 'text-slate-500 hover:text-slate-800 pb-2.5 transition-colors'"
                class="focus:outline-none"
            >
                Basic Info
            </button>
            <button
                type="button"
                @click="activeTab = 'addresses'"
                :class="activeTab === 'addresses' ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-2.5 -mb-[1px]' : 'text-slate-500 hover:text-slate-800 pb-2.5 transition-colors'"
                class="focus:outline-none"
            >
                Addresses
            </button>
            <button
                type="button"
                @click="activeTab = 'bank-accounts'"
                :class="activeTab === 'bank-accounts' ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-2.5 -mb-[1px]' : 'text-slate-500 hover:text-slate-800 pb-2.5 transition-colors'"
                class="focus:outline-none"
            >
                Bank Accounts
            </button>
        </div>

        <!-- Single Form Spanning Tabs -->
        <form
            id="contact-form"
            method="POST"
            action="{{ $contact->exists ? route('contacts.update', $contact->id) : route('contacts.store') }}"
            novalidate
            @submit="handleSubmit($event)"
            class="pt-6 max-w-4xl"
        >
            @csrf
            @if($contact->exists)
                @method('PUT')
            @endif

            <!-- TAB 1: BASIC INFO (Images 2 & 3) -->
            <div x-show="activeTab === 'basic-info'" class="space-y-6">
                <!-- Checkbox: Active -->
                <div class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        name="active"
                        id="active"
                        value="1"
                        {{ old('active', $contact->active ?? true) ? 'checked' : '' }}
                        class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                    />
                    <label for="active" class="text-sm font-normal text-slate-800 cursor-pointer select-none">
                        Active
                    </label>
                </div>

                <!-- Row 1: Name * (left) + Meta company (right) -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-7">
                        <div class="relative">
                            <div class="relative">
                                <span class="material-icons-outlined text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">apartment</span>
                                <input
                                    type="text"
                                    name="name"
                                    id="name"
                                    x-model="name"
                                    @input="touch('name')"
                                    @blur="touch('name')"
                                    :class="errors.name ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                    class="peer w-full pl-9 pr-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="Name"
                                />
                            </div>
                            <label
                                for="name"
                                :class="errors.name ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                            >
                                Name <span class="text-slate-400">*</span>
                            </label>
                        </div>
                        <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <div class="md:col-span-5 relative">
                        <select
                            name="companyId"
                            id="companyId"
                            x-model="selectedCompanyId"
                            class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                        >
                            <option value="">Meta company</option>
                            @foreach($companies as $cmp)
                                <option value="{{ $cmp->id }}" {{ (string) $selectedCompanyId === (string) $cmp->id ? 'selected' : '' }}>
                                    {{ $cmp->name }}
                                </option>
                            @endforeach
                        </select>
                        <label
                            for="companyId"
                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Meta company
                        </label>
                        <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                    </div>
                </div>

                <!-- Row 2: Types (full-width) -->
                <div class="relative">
                    <select
                        name="type_id"
                        id="type_id"
                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                    >
                        <option value="">Types</option>
                        @foreach($types as $typeOpt)
                            <option value="{{ $typeOpt->id }}" {{ (string) $selectedTypeId === (string) $typeOpt->id ? 'selected' : '' }}>
                                {{ $typeOpt->name }}
                            </option>
                        @endforeach
                    </select>
                    <label
                        for="type_id"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                    >
                        Types
                    </label>
                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                </div>

                <!-- Row 3: Template language * + Country * + Code Meta -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Template language * -->
                    <div>
                        <div class="relative">
                            <select
                                name="language_id"
                                id="language_id"
                                x-model="languageId"
                                @change="touch('languageId')"
                                @blur="touch('languageId')"
                                :class="errors.languageId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Template language</option>
                                @foreach($languages as $lang)
                                    <option value="{{ $lang->id }}" {{ (string) $selectedLanguageId === (string) $lang->id ? 'selected' : '' }}>
                                        {{ $lang->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label
                                for="language_id"
                                :class="errors.languageId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                            >
                                Template language <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.languageId" x-text="errors.languageId" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <!-- Country * -->
                    <div>
                        <div class="relative">
                            <select
                                name="countryId"
                                id="countryId"
                                x-model="countryId"
                                @change="touch('countryId')"
                                @blur="touch('countryId')"
                                :class="errors.countryId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Country</option>
                                @foreach($countries as $cntry)
                                    <option value="{{ $cntry->id }}" {{ old('countryId', $contact->country_id ?? $contact->countryId) == $cntry->id ? 'selected' : '' }}>
                                        {{ $cntry->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label
                                for="countryId"
                                :class="errors.countryId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                            >
                                Country <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.countryId" x-text="errors.countryId" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <!-- Code Meta with Building Icon -->
                    <div class="relative">
                        <div class="relative">
                            <span class="material-icons-outlined text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">apartment</span>
                            <input
                                type="text"
                                name="codeMeta"
                                id="codeMeta"
                                value="{{ old('codeMeta', $contact->codeMeta) }}"
                                class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                placeholder="Code Meta"
                            />
                        </div>
                        <label
                            for="codeMeta"
                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Code Meta
                        </label>
                    </div>
                </div>

                <!-- Row 4: Registration + VAT + EORI Number -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Registration with Briefcase Icon -->
                    <div class="relative">
                        <div class="relative">
                            <span class="material-icons-outlined text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">business_center</span>
                            <input
                                type="text"
                                name="registration"
                                id="registration"
                                value="{{ old('registration', $contact->registration) }}"
                                class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                placeholder="Registration"
                            />
                        </div>
                        <label
                            for="registration"
                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Registration
                        </label>
                    </div>

                    <!-- VAT with Building Icon -->
                    <div class="relative">
                        <div class="relative">
                            <span class="material-icons-outlined text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">apartment</span>
                            <input
                                type="text"
                                name="vat"
                                id="vat"
                                value="{{ old('vat', $contact->vat) }}"
                                class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                placeholder="VAT"
                            />
                        </div>
                        <label
                            for="vat"
                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            VAT
                        </label>
                    </div>

                    <!-- EORI Number -->
                    <div class="relative">
                        <input
                            type="text"
                            name="eoriNumber"
                            id="eoriNumber"
                            value="{{ old('eoriNumber', $contact->eoriNumber) }}"
                            class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                            placeholder="EORI Number"
                        />
                        <label
                            for="eoriNumber"
                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            EORI Number
                        </label>
                    </div>
                </div>

                <!-- Row 5: Website (Image 3) -->
                <div class="relative">
                    <div class="relative">
                        <span class="material-icons-outlined text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">public</span>
                        <input
                            type="text"
                            name="website"
                            id="website"
                            value="{{ old('website', $contact->website) }}"
                            class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                            placeholder="Website"
                        />
                    </div>
                    <label
                        for="website"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                    >
                        Website
                    </label>
                </div>

                <!-- Row 6: Additional Information (Image 3) -->
                <div class="relative">
                    <textarea
                        name="additionalInformation"
                        id="additionalInformation"
                        rows="4"
                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors resize-y"
                        placeholder="Additional Information"
                    >{{ old('additionalInformation', $contact->additionalInformation) }}</textarea>
                    <label
                        for="additionalInformation"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                    >
                        Additional Information
                    </label>
                </div>

                <!-- Row 7: Associated Product (Image 3) -->
                <div class="relative">
                    <select
                        name="product_id"
                        id="product_id"
                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                    >
                        <option value="">Associated Product</option>
                        @php
                            $selectedProductId = $contact->products ? $contact->products->pluck('id')->first() : null;
                        @endphp
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ old('product_id', $selectedProductId) == $prod->id ? 'selected' : '' }}>
                                {{ $prod->name }}
                            </option>
                        @endforeach
                    </select>
                    <label
                        for="product_id"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                    >
                        Associated Product
                    </label>
                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                </div>

                <!-- Activities Section -->
                @if($contact->exists)
                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <div class="flex items-center gap-2 mb-6">
                            <span class="material-icons-outlined text-slate-700 text-xl">assignment</span>
                            <h3 class="font-bold text-slate-900 text-base">Activities</h3>
                        </div>

                        @if(isset($activities) && $activities->count() > 0)
                            <div class="relative pl-2 max-h-96 overflow-y-auto pr-3 custom-scrollbar">
                                <div class="space-y-6">
                                    @foreach($activities as $act)
                                        @php
                                            $dt = $act->date_time ?? $act->dateTime;
                                            $userName = $act->user?->displayName ?? $act->user?->name ?? 'System';
                                        @endphp
                                        <div class="flex items-start gap-6 relative">
                                            <div class="w-24 text-right shrink-0 pt-0.5">
                                                <div class="text-xs font-mono text-slate-500 leading-tight">
                                                    {{ $dt ? \Carbon\Carbon::parse($dt)->format('d M y') : '' }}
                                                </div>
                                                <div class="text-xs font-mono text-slate-500 leading-tight">
                                                    {{ $dt ? \Carbon\Carbon::parse($dt)->format('H:i:s') : '' }}
                                                </div>
                                            </div>

                                            <div class="flex flex-col items-center shrink-0 w-12 relative z-10">
                                                @if(!empty($act->user?->photo_url))
                                                    <img src="{{ $act->user->photo_url }}" alt="{{ $userName }}" class="w-9 h-9 rounded-full object-cover border-2 border-white shadow-xs">
                                                @else
                                                    <div class="w-9 h-9 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center border-2 border-white shadow-xs">
                                                        <span class="material-icons text-base">person</span>
                                                    </div>
                                                @endif
                                                <span class="text-[11px] font-semibold text-slate-700 mt-1 text-center leading-tight">{{ $userName }}</span>
                                                @if(!$loop->last)
                                                    <div class="w-0.5 h-6 bg-slate-200 mt-1"></div>
                                                @endif
                                            </div>

                                            <div class="flex-1 min-w-0 pt-1.5">
                                                <div class="text-xs font-bold text-slate-900 tracking-wide uppercase">
                                                    {{ $act->action ?? 'UPDATED' }}
                                                </div>
                                                @if(!empty($act->readable_history))
                                                    <ul class="text-xs text-slate-600 mt-1 space-y-0.5 break-words">
                                                        @foreach($act->readable_history as $line)
                                                            <li>{{ $line }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- TAB 2: ADDRESSES (Images 4 & 5) -->
            <div x-show="activeTab === 'addresses'" class="space-y-8" style="display: none;">
                <template x-for="(addr, aIdx) in addresses" :key="aIdx">
                    <div class="space-y-6 pb-6 border-b border-slate-200">
                        <input type="hidden" :name="'addresses[' + aIdx + '][id]'" :value="addr.id">

                        <!-- Green Pill Header Banner (Image 4) -->
                        <div class="w-full bg-[#2e7d32] text-white text-xs font-semibold py-1.5 px-4 rounded-full text-center tracking-wide">
                            <span x-text="'Address #' + (aIdx + 1) + ' -'">Address #1 -</span>
                        </div>

                        <!-- Address Name * with Pin Icon -->
                        <div>
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">location_on</span>
                                    <input
                                        type="text"
                                        :name="'addresses[' + aIdx + '][addressName]'"
                                        :id="'addr_name_' + aIdx"
                                        x-model="addr.addressName"
                                        @input="touchAddress(aIdx, 'addressName')"
                                        @blur="touchAddress(aIdx, 'addressName')"
                                        :class="addrErr(aIdx, 'addressName') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Address Name"
                                    />
                                </div>
                                <label
                                    :for="'addr_name_' + aIdx"
                                    :class="addrErr(aIdx, 'addressName') ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                                >
                                    Address Name <span class="text-slate-400">*</span>
                                </label>
                            </div>
                            <p x-show="addrErr(aIdx, 'addressName')" x-text="addrErr(aIdx, 'addressName')" x-cloak class="text-xs text-red-500 mt-1"></p>
                        </div>

                        <!-- Address Line 1 * -->
                        <div>
                            <div class="relative">
                                <input
                                    type="text"
                                    :name="'addresses[' + aIdx + '][addressLine1]'"
                                    :id="'addr_l1_' + aIdx"
                                    x-model="addr.addressLine1"
                                    @input="touchAddress(aIdx, 'addressLine1')"
                                    @blur="touchAddress(aIdx, 'addressLine1')"
                                    :class="addrErr(aIdx, 'addressLine1') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                    class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="Address Line 1"
                                />
                                <label
                                    :for="'addr_l1_' + aIdx"
                                    :class="addrErr(aIdx, 'addressLine1') ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                                >
                                    Address Line 1 <span class="text-slate-400">*</span>
                                </label>
                            </div>
                            <p x-show="addrErr(aIdx, 'addressLine1')" x-text="addrErr(aIdx, 'addressLine1')" x-cloak class="text-xs text-red-500 mt-1"></p>
                        </div>

                        <!-- Address Line 2 -->
                        <div class="relative">
                            <input
                                type="text"
                                :name="'addresses[' + aIdx + '][addressLine2]'"
                                :id="'addr_l2_' + aIdx"
                                x-model="addr.addressLine2"
                                class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                placeholder="Address Line 2"
                            />
                            <label
                                :for="'addr_l2_' + aIdx"
                                class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                            >
                                Address Line 2
                            </label>
                        </div>

                        <!-- Country * + State/County -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-4">
                                <div class="relative">
                                    <select
                                        :name="'addresses[' + aIdx + '][country_id]'"
                                        :id="'addr_cntry_' + aIdx"
                                        x-model="addr.country_id"
                                        @change="touchAddress(aIdx, 'country_id')"
                                        @blur="touchAddress(aIdx, 'country_id')"
                                        :class="addrErr(aIdx, 'country_id') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                        class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                                    >
                                        <option value="">Country</option>
                                        @foreach($countries as $cntry)
                                            <option value="{{ $cntry->id }}" :selected="String(addr.country_id) === '{{ $cntry->id }}'">{{ $cntry->name }}</option>
                                        @endforeach
                                    </select>
                                    <label
                                        :for="'addr_cntry_' + aIdx"
                                        :class="addrErr(aIdx, 'country_id') ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                                    >
                                        Country <span class="text-slate-400">*</span>
                                    </label>
                                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                                </div>
                                <p x-show="addrErr(aIdx, 'country_id')" x-text="addrErr(aIdx, 'country_id')" x-cloak class="text-xs text-red-500 mt-1"></p>
                            </div>

                            <div class="md:col-span-8 relative">
                                <input
                                    type="text"
                                    :name="'addresses[' + aIdx + '][state]'"
                                    :id="'addr_state_' + aIdx"
                                    x-model="addr.state"
                                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="State/County"
                                />
                                <label
                                    :for="'addr_state_' + aIdx"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    State/County
                                </label>
                            </div>
                        </div>

                        <!-- City * + Postal Code + Postal Box -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <div class="relative">
                                    <input
                                        type="text"
                                        :name="'addresses[' + aIdx + '][city]'"
                                        :id="'addr_city_' + aIdx"
                                        x-model="addr.city"
                                        @input="touchAddress(aIdx, 'city')"
                                        @blur="touchAddress(aIdx, 'city')"
                                        :class="addrErr(aIdx, 'city') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                        class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="City"
                                    />
                                    <label
                                        :for="'addr_city_' + aIdx"
                                        :class="addrErr(aIdx, 'city') ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                                    >
                                        City <span class="text-slate-400">*</span>
                                    </label>
                                </div>
                                <p x-show="addrErr(aIdx, 'city')" x-text="addrErr(aIdx, 'city')" x-cloak class="text-xs text-red-500 mt-1"></p>
                            </div>

                            <div class="relative">
                                <input
                                    type="text"
                                    :name="'addresses[' + aIdx + '][postalCode]'"
                                    :id="'addr_pc_' + aIdx"
                                    x-model="addr.postalCode"
                                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="Postal Code"
                                />
                                <label
                                    :for="'addr_pc_' + aIdx"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Postal Code
                                </label>
                            </div>

                            <div class="relative">
                                <input
                                    type="text"
                                    :name="'addresses[' + aIdx + '][postalBox]'"
                                    :id="'addr_pb_' + aIdx"
                                    x-model="addr.postalBox"
                                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="Postal Box"
                                />
                                <label
                                    :for="'addr_pb_' + aIdx"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Postal Box
                                </label>
                            </div>
                        </div>

                        <!-- For google maps search -->
                        <div class="relative">
                            <input
                                type="text"
                                :name="'addresses[' + aIdx + '][forGoogleMapsSearch]'"
                                :id="'addr_map_' + aIdx"
                                x-model="addr.forGoogleMapsSearch"
                                class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                placeholder="Help to search the address in google maps"
                            />
                            <label
                                :for="'addr_map_' + aIdx"
                                class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                            >
                                For google maps search
                            </label>
                        </div>

                        <!-- Inner Contacts Card (Image 5) -->
                        <div class="border border-slate-200 rounded-xl p-5 bg-white space-y-4 shadow-2xs">
                            <h4 class="font-bold text-slate-800 text-sm">Contacts</h4>

                            <!-- Row 1: Name * + Job title -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <div class="relative">
                                        <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">location_on</span>
                                        <input
                                            type="text"
                                            :name="'addresses[' + aIdx + '][contact_person][name]'"
                                            :id="'addr_cp_name_' + aIdx"
                                            x-model="addr.contact_person.name"
                                            @input="touchAddress(aIdx, 'cp_name')"
                                            @blur="touchAddress(aIdx, 'cp_name')"
                                            :class="addrErr(aIdx, 'cp_name') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                            class="peer w-full pl-9 pr-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                            placeholder="Name"
                                        />
                                        <label
                                            :for="'addr_cp_name_' + aIdx"
                                            :class="addrErr(aIdx, 'cp_name') ? 'text-red-500' : 'text-slate-500'"
                                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none"
                                        >
                                            Name <span class="text-slate-400">*</span>
                                        </label>
                                    </div>
                                    <p x-show="addrErr(aIdx, 'cp_name')" x-text="addrErr(aIdx, 'cp_name')" x-cloak class="text-xs text-red-500 mt-1"></p>
                                </div>

                                <div class="relative">
                                    <input
                                        type="text"
                                        :name="'addresses[' + aIdx + '][contact_person][job_title]'"
                                        x-model="addr.contact_person.job_title"
                                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Job title"
                                    />
                                    <label class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 pointer-events-none">
                                        Job title
                                    </label>
                                </div>
                            </div>

                            <!-- Row 2: e-mail -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">mail</span>
                                    <input
                                        type="email"
                                        :name="'addresses[' + aIdx + '][contact_person][email]'"
                                        x-model="addr.contact_person.email"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="e-mail"
                                    />
                                </div>
                                <label class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 pointer-events-none">
                                    e-mail
                                </label>
                            </div>

                            <!-- Row 3: Phone number * + Phone number 2 -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <div class="relative">
                                        <input
                                            type="text"
                                            :name="'addresses[' + aIdx + '][contact_person][phone]'"
                                            :id="'addr_cp_phone_' + aIdx"
                                            x-model="addr.contact_person.phone"
                                            @input="touchAddress(aIdx, 'cp_phone')"
                                            @blur="touchAddress(aIdx, 'cp_phone')"
                                            :class="addrErr(aIdx, 'cp_phone') ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                            class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                            placeholder="Phone number"
                                        />
                                        <label
                                            :for="'addr_cp_phone_' + aIdx"
                                            :class="addrErr(aIdx, 'cp_phone') ? 'text-red-500' : 'text-slate-500'"
                                            class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none"
                                        >
                                            Phone number <span class="text-slate-400">*</span>
                                        </label>
                                    </div>
                                    <p x-show="addrErr(aIdx, 'cp_phone')" x-text="addrErr(aIdx, 'cp_phone')" x-cloak class="text-xs text-red-500 mt-1"></p>
                                </div>

                                <div class="relative">
                                    <input
                                        type="text"
                                        :name="'addresses[' + aIdx + '][contact_person][phone2]'"
                                        x-model="addr.contact_person.phone2"
                                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Phone number 2"
                                    />
                                    <label class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 pointer-events-none">
                                        Phone number 2
                                    </label>
                                </div>
                            </div>

                            <!-- Row 4: Mobile + Department -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="relative">
                                    <input
                                        type="text"
                                        :name="'addresses[' + aIdx + '][contact_person][mobile]'"
                                        x-model="addr.contact_person.mobile"
                                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Mobile"
                                    />
                                    <label class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 pointer-events-none">
                                        Mobile
                                    </label>
                                </div>

                                <div class="relative">
                                    <select
                                        :name="'addresses[' + aIdx + '][contact_person][department]'"
                                        x-model="addr.contact_person.department"
                                        class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                                    >
                                        <option value="">Department</option>
                                        @foreach(['Sales', 'Procurement', 'Finance', 'Logistics', 'Operations', 'Management'] as $dept)
                                            <option value="{{ $dept }}">{{ $dept }}</option>
                                        @endforeach
                                    </select>
                                    <label class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 pointer-events-none">
                                        Department
                                    </label>
                                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                                </div>
                            </div>

                            <!-- + Add a contact inside this card -->
                            <div class="flex justify-end pt-2">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 text-slate-900 hover:text-indigo-600 font-semibold text-xs transition-colors focus:outline-none"
                                >
                                    <span class="material-icons text-base text-slate-800">add_circle</span>
                                    <span>Add a contact</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- + Add an address button (Image 5) -->
                <button
                    type="button"
                    @click="addAddress()"
                    class="inline-flex items-center gap-2 text-slate-900 hover:text-indigo-600 font-semibold text-sm transition-colors pt-1 focus:outline-none"
                >
                    <span class="material-icons text-lg text-slate-800">add_circle</span>
                    <span>Add an address</span>
                </button>
            </div>

            <!-- TAB 3: BANK ACCOUNTS -->
            <div x-show="activeTab === 'bank-accounts'" class="space-y-6" style="display: none;">
                <template x-for="(account, index) in bankAccounts" :key="index">
                    <div class="space-y-6 pb-6">
                        <input type="hidden" :name="'bank_accounts[' + index + '][id]'" :value="account.id">

                        <!-- Row 1: Description + Bank Name -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Description -->
                            <div class="relative">
                                <input
                                    type="text"
                                    :name="'bank_accounts[' + index + '][description]'"
                                    :id="'c_ba_desc_' + index"
                                    x-model="account.description"
                                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                    placeholder="Description"
                                />
                                <label
                                    :for="'c_ba_desc_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Description
                                </label>
                            </div>

                            <!-- Bank Name with Briefcase Icon -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">business_center</span>
                                    <input
                                        type="text"
                                        :name="'bank_accounts[' + index + '][name]'"
                                        :id="'c_ba_name_' + index"
                                        x-model="account.name"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Bank Name"
                                    />
                                </div>
                                <label
                                    :for="'c_ba_name_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Bank Name
                                </label>
                            </div>
                        </div>

                        <!-- Row 2: Sort Code + Account Number with Column/Bank Icon -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Sort Code -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">account_balance</span>
                                    <input
                                        type="text"
                                        :name="'bank_accounts[' + index + '][sortCode]'"
                                        :id="'c_ba_sort_' + index"
                                        x-model="account.sortCode"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Sort Code"
                                    />
                                </div>
                                <label
                                    :for="'c_ba_sort_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Sort Code
                                </label>
                            </div>

                            <!-- Account Number -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">account_balance</span>
                                    <input
                                        type="text"
                                        :name="'bank_accounts[' + index + '][accountNumber]'"
                                        :id="'c_ba_acc_' + index"
                                        x-model="account.accountNumber"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="Account Number"
                                    />
                                </div>
                                <label
                                    :for="'c_ba_acc_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    Account Number
                                </label>
                            </div>
                        </div>

                        <!-- Row 3: IBAN + SWIFT -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- IBAN with Briefcase Icon -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">business_center</span>
                                    <input
                                        type="text"
                                        :name="'bank_accounts[' + index + '][iban]'"
                                        :id="'c_ba_iban_' + index"
                                        x-model="account.iban"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="IBAN"
                                    />
                                </div>
                                <label
                                    :for="'c_ba_iban_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    IBAN
                                </label>
                            </div>

                            <!-- SWIFT with Bank/Column Icon -->
                            <div class="relative">
                                <div class="relative">
                                    <span class="material-icons text-slate-500 text-lg absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">account_balance</span>
                                    <input
                                        type="text"
                                        :name="'bank_accounts[' + index + '][swift]'"
                                        :id="'c_ba_swift_' + index"
                                        x-model="account.swift"
                                        class="peer w-full pl-9 pr-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                                        placeholder="SWIFT"
                                    />
                                </div>
                                <label
                                    :for="'c_ba_swift_' + index"
                                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                                >
                                    SWIFT
                                </label>
                            </div>
                        </div>

                        <!-- Trash Icon Centered Below -->
                        <div class="flex justify-center pt-1">
                            <button
                                type="button"
                                @click="removeAccount(index)"
                                class="text-slate-500 hover:text-red-500 transition-colors p-1"
                                title="Remove bank account"
                            >
                                <span class="material-icons-outlined text-base">delete</span>
                            </button>
                        </div>
                    </div>
                </template>

                <div class="border-b border-slate-100 my-2"></div>

                <!-- Add a bank account button -->
                <button
                    type="button"
                    @click="addAccount()"
                    class="inline-flex items-center gap-2 text-slate-900 hover:text-indigo-600 font-semibold text-sm transition-colors pt-2 focus:outline-none"
                >
                    <span class="material-icons text-xl text-slate-800">add_circle</span>
                    <span>Add a bank account</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function contactFormPage() {
    return {
        activeTab: 'basic-info',
        name: @json(old('name', $contact->name ?? '')),
        languageId: @json((string) $selectedLanguageId),
        countryId: @json((string) old('countryId', $contact->country_id ?? $contact->countryId ?? '')),
        selectedCompanyId: @json((string) $selectedCompanyId),
        allowedCompanyIds: @json($allowedCompanyIds),
        addresses: @json($initialAddresses),
        bankAccounts: @json($initialBankAccounts),
        touched: {},
        errors: {},
        addressErrors: {},
        get canEditCompany() {
            if (!this.selectedCompanyId) return true;
            return this.allowedCompanyIds.includes(Number(this.selectedCompanyId));
        },
        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            if (field === 'name') {
                const v = (this.name || '').trim();
                if (!v) this.errors.name = 'You must enter a name';
                else if (v.length < 5) this.errors.name = 'Name must be at least 5 characters';
                else delete this.errors.name;
            } else if (field === 'languageId') {
                const v = String(this.languageId || '').trim();
                if (!v) this.errors.languageId = 'You must select a template language';
                else delete this.errors.languageId;
            } else if (field === 'countryId') {
                const v = String(this.countryId || '').trim();
                if (!v) this.errors.countryId = 'You must select a country';
                else delete this.errors.countryId;
            }
        },
        hasAddressData(addr) {
            if (!addr) return false;
            const cp = addr.contact_person || {};
            return Boolean(
                addr.id ||
                String(addr.addressName || '').trim() ||
                String(addr.addressLine1 || '').trim() ||
                String(addr.addressLine2 || '').trim() ||
                String(addr.country_id || '').trim() ||
                String(addr.state || '').trim() ||
                String(addr.city || '').trim() ||
                String(addr.postalCode || '').trim() ||
                String(addr.postalBox || '').trim() ||
                String(addr.forGoogleMapsSearch || '').trim() ||
                String(cp.name || '').trim() ||
                String(cp.job_title || '').trim() ||
                String(cp.email || '').trim() ||
                String(cp.phone || '').trim() ||
                String(cp.mobile || '').trim()
            );
        },
        validateAddressField(idx, field) {
            const addr = this.addresses[idx];
            if (!addr) return;
            const key = `${idx}.${field}`;
            let raw = addr[field];
            if (field === 'cp_name') raw = addr.contact_person ? addr.contact_person.name : '';
            else if (field === 'cp_phone') raw = addr.contact_person ? addr.contact_person.phone : '';
            const val = String(raw || '').trim();
            const labels = {
                addressName: 'You must enter an address name',
                addressLine1: 'You must enter address line 1',
                country_id: 'You must select a country',
                city: 'You must enter a city',
                cp_name: 'You must enter a contact name',
                cp_phone: 'You must enter a phone number',
            };
            if (!val) this.addressErrors[key] = labels[field] || 'This field is required';
            else delete this.addressErrors[key];
        },
        touchAddress(idx, field) {
            this.validateAddressField(idx, field);
        },
        addrErr(idx, field) {
            return this.addressErrors[`${idx}.${field}`] || '';
        },
        validateAll() {
            ['name', 'languageId', 'countryId'].forEach((f) => {
                this.touched[f] = true;
                this.validateField(f);
            });
            this.addressErrors = {};
            this.addresses.forEach((addr, idx) => {
                if (this.hasAddressData(addr) || this.activeTab === 'addresses' || this.addresses.length > 1) {
                    ['addressName', 'addressLine1', 'country_id', 'city', 'cp_name', 'cp_phone'].forEach((f) => {
                        this.validateAddressField(idx, f);
                    });
                }
            });
            return Object.keys(this.errors).length === 0 && Object.keys(this.addressErrors).length === 0;
        },
        handleSubmit(event) {
            if (!this.validateAll()) {
                event.preventDefault();
                const basicMap = { name: 'name', languageId: 'language_id', countryId: 'countryId' };
                const firstBasic = ['name', 'languageId', 'countryId'].find((k) => this.errors[k]);
                if (firstBasic) {
                    this.activeTab = 'basic-info';
                    this.$nextTick(() => {
                        const el = document.getElementById(basicMap[firstBasic]);
                        if (el) el.focus();
                        if (window.showToast) window.showToast(this.errors[firstBasic], 'error');
                    });
                    return;
                }
                const firstAddrKey = Object.keys(this.addressErrors)[0];
                if (firstAddrKey) {
                    const [idx, field] = firstAddrKey.split('.');
                    const idMap = {
                        addressName: `addr_name_${idx}`,
                        addressLine1: `addr_l1_${idx}`,
                        country_id: `addr_cntry_${idx}`,
                        city: `addr_city_${idx}`,
                        cp_name: `addr_cp_name_${idx}`,
                        cp_phone: `addr_cp_phone_${idx}`,
                    };
                    this.activeTab = 'addresses';
                    this.$nextTick(() => {
                        const el = document.getElementById(idMap[field]);
                        if (el) el.focus();
                        if (window.showToast) window.showToast(this.addressErrors[firstAddrKey], 'error');
                    });
                }
            }
        },
        addAddress() {
            this.addresses.push({
                id: null,
                addressName: '',
                addressLine1: '',
                addressLine2: '',
                country_id: '',
                state: '',
                city: '',
                postalCode: '',
                postalBox: '',
                forGoogleMapsSearch: '',
                contact_person: { name: '', job_title: '', email: '', phone: '', phone2: '', mobile: '', department: '' }
            });
        },
        removeAddress(index) {
            if (this.addresses.length > 1) {
                this.addresses.splice(index, 1);
            }
        },
        addAccount() {
            this.bankAccounts.push({ id: null, description: '', name: '', sortCode: '', accountNumber: '', iban: '', swift: '' });
        },
        removeAccount(index) {
            if (this.bankAccounts.length > 1) {
                this.bankAccounts.splice(index, 1);
            } else {
                this.bankAccounts = [{ id: null, description: '', name: '', sortCode: '', accountNumber: '', iban: '', swift: '' }];
            }
        },
    };
}
</script>
@endpush
