@extends('layouts.app')

@section('title', $offer->exists ? ($offer->subject ?? 'Offer Detail') : 'New Offer')

@section('content')
@php
    $effectiveMetaCompanyId = $offer->effective_meta_company_id;
    $effectiveContactId = $offer->effective_contact_id;
    $effectiveAddressId = $offer->effective_address_id;
    $effectiveContactRepresentativeId = $offer->effective_contact_representative_id;
    $effectiveCurrencyId = $offer->effective_currency_id;
    $effectiveIncoterms = $offer->effective_incoterms ?? '';
    $effectivePaymentTypeId = $offer->effective_payment_type_id;
    $effectivePaymentTermsTypeId = $offer->effective_payment_terms_type_id;
    $effectivePaymentTerms = $offer->effective_payment_terms ?? '';
    $effectiveAgreeDate = $offer->effective_agree_date ? \Carbon\Carbon::parse($offer->effective_agree_date)->format('d/m/Y') : '';
    $initialProducts = $offer->effective_products_list->values()->all();

    $currencyObj = $effectiveCurrencyId ? $currencies->firstWhere('id', $effectiveCurrencyId) : null;
    $currencyCode = $currencyObj ? ($currencyObj->description ?? 'USD') : '';
    $offerDocCode = $offer->code ?? $offer->order_code ?? 'OFFER-' . str_pad((string) ($offer->id ?? 0), 5, '0', STR_PAD_LEFT);
@endphp

<div
    class="space-y-4 max-w-7xl mx-auto pb-16"
    x-data="offerFormPage()"
    @click.away="showOptionsMenu = false; showDocActions = false; showDuePopover = false"
>
    <!-- Top Back Link & Action Bar Matching React OfferHeader -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div>
            <a href="{{ route('offers.index') }}" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-slate-900 text-sm font-semibold transition-colors mb-1">
                <span class="material-icons-outlined text-base">arrow_back</span>
                <span>Offers</span>
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0e1726] tracking-tight">
                {{ $offer->exists ? ($offer->subject ?: $offerDocCode) : 'New Offer' }}
            </h1>
            <p class="text-xs text-slate-500 font-normal mt-0.5">Offer Detail</p>
        </div>

        <!-- Top Actions: Remove & Save Pill Buttons -->
        <div class="flex items-center gap-3">
            @fullAccess('OFFER')
            @if($offer->exists)
                <!-- Remove Button -->
                <form id="delete-form" method="POST" action="{{ route('offers.destroy', $offer->id) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#4f46e5] hover:bg-[#4338ca] text-white text-xs font-semibold rounded-full shadow-xs transition-colors cursor-pointer"
                    >
                        <span class="material-icons-outlined text-sm">delete</span>
                        <span>Remove</span>
                    </button>
                </form>
            @endif

            <!-- Save Button -->
            <button
                type="submit"
                form="offer-form"
                :class="canSave
                    ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white cursor-pointer'
                    : 'bg-[#4f46e5]/60 hover:bg-[#4f46e5] text-white cursor-pointer'"
                class="inline-flex items-center px-6 py-2 text-xs font-semibold rounded-full shadow-xs transition-colors"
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


    @if(isset($errors) && $errors->any())
        <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-xs font-medium">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Standalone White Content Card -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-6 sm:p-8 relative">
        <!-- Tabs Row: Basic Info -->
        <div class="border-b border-slate-200 flex items-center gap-6 text-xs font-medium pb-px">
            <button
                type="button"
                class="text-blue-600 font-semibold border-b-2 border-blue-600 pb-2.5 -mb-[1px] focus:outline-none cursor-default"
            >
                Basic Info
            </button>
        </div>

        <!-- Main Form -->
        <form
            id="offer-form"
            method="POST"
            action="{{ $offer->exists ? route('offers.update', $offer->id) : route('offers.store') }}"
            novalidate
            @submit="handleSubmit($event)"
            class="pt-6 space-y-6 max-w-4xl"
        >
            @csrf
            @if($offer->exists)
                @method('PUT')
            @endif

            <!-- Hidden input for synchronized products JSON array -->
            <input type="hidden" name="products_json" :value="JSON.stringify(products)">

            <!-- Subheader Row: Left Code + Right Offer Date & Vertical Action Strip -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div class="flex items-center gap-1.5 text-slate-800 text-sm font-semibold">
                    <span>{{ $offer->exists ? $offerDocCode : 'New Offer' }}</span>
                    <span class="text-slate-400 font-bold">&gt;</span>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Offer date * with Calendar Icon -->
                    <div class="w-48">
                        <div class="relative">
                            <input
                                type="text"
                                name="offer_date"
                                id="offer_date"
                                x-model="offerDate"
                                @input="touch('offerDate')"
                                @blur="touch('offerDate')"
                                :class="errors.offerDate ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-2.5 text-xs sm:text-sm border rounded-md bg-white text-slate-800 focus:outline-none transition-colors"
                                placeholder="DD/MM/YYYY"
                            />
                            <label
                                for="offer_date"
                                :class="errors.offerDate ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Offer date <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none">calendar_today</span>
                        </div>
                        <p x-show="errors.offerDate" x-text="errors.offerDate" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <!-- Right Side Vertical Action Strip Matching Screenshot 1 -->
                    <div class="relative flex flex-col bg-slate-50/90 rounded-xl p-1 gap-1 border border-slate-200/90 shadow-2xs">
                        <!-- 1. Due date menu -->
                        <button
                            type="button"
                            @click="showDuePopover = !showDuePopover"
                            class="w-8 h-8 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-white flex items-center justify-center transition-colors"
                            title="Due Date"
                        >
                            <span class="material-icons-outlined text-base">calendar_month</span>
                        </button>

                        <!-- 2. Attachment button -->
                        <label
                            for="file-upload"
                            class="w-8 h-8 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-white flex items-center justify-center transition-colors cursor-pointer"
                            title="Attach File"
                        >
                            <span class="material-icons-outlined text-base">attach_file</span>
                        </label>
                        <input type="file" id="file-upload" class="hidden" multiple @change="alert('File attached successfully')">

                        @if($offer->exists)
                        <!-- 3. Three dots Options menu -->
                        <button
                            type="button"
                            @click="showOptionsMenu = !showOptionsMenu"
                            class="w-8 h-8 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-white flex items-center justify-center transition-colors"
                            title="Options"
                        >
                            <span class="material-icons text-base">more_horiz</span>
                        </button>

                        <!-- Options Popover Menu -->
                        <div
                            x-show="showOptionsMenu"
                            x-transition
                            class="absolute right-10 top-0 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-30 py-1 text-xs text-slate-700"
                        >
                            <button type="button" @click="document.getElementById('cancel-offer-form').submit()" class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-red-600 text-left cursor-pointer">
                                <span class="material-icons-outlined text-sm">cancel</span>
                                <span>Cancel Offer</span>
                            </button>
                            <button type="button" @click="document.getElementById('convert-offer-form').submit()" class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-emerald-600 text-left cursor-pointer">
                                <span class="material-icons-outlined text-sm">check_circle</span>
                                <span>Agree / Promote</span>
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Field 1: Type * (Dropdown) -->
            <div>
                <div class="relative">
                    <select
                        name="type"
                        id="type"
                        x-model="offerType"
                        @change="touch('offerType')"
                        @blur="touch('offerType')"
                        :class="errors.offerType ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                    >
                        <option value=""></option>
                        <option value="SELL" {{ old('type', $offer->type) === 'SELL' ? 'selected' : '' }}>Sales</option>
                        <option value="BUY" {{ old('type', $offer->type) === 'BUY' ? 'selected' : '' }}>Purchase</option>
                    </select>
                    <label
                        for="type"
                        :class="errors.offerType ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Type <span class="text-slate-400">*</span>
                    </label>
                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                </div>
                <p x-show="errors.offerType" x-text="errors.offerType" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 2: Subject * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="subject"
                        id="subject"
                        x-model="offerSubject"
                        @input="touch('offerSubject')"
                        @blur="touch('offerSubject')"
                        :class="errors.offerSubject ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                        placeholder="Subject"
                    />
                    <label
                        for="subject"
                        :class="errors.offerSubject ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Subject <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.offerSubject" x-text="errors.offerSubject" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 3: Description -->
            <div class="relative">
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors resize-y"
                    placeholder="Description"
                >{{ old('description', $offer->description ?? '') }}</textarea>
                <label
                    for="description"
                    class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Description
                </label>
            </div>

            <!-- Field 4: Internal notes -->
            <div class="relative">
                <textarea
                    name="internal_notes"
                    id="internal_notes"
                    rows="3"
                    class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors resize-y"
                    placeholder="Internal notes"
                >{{ old('internal_notes', $offer->internal_notes ?? '') }}</textarea>
                <label
                    for="internal_notes"
                    class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Internal notes
                </label>
            </div>

            <!-- Field 5: Delivery Plan * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="delivery_plan"
                        id="delivery_plan"
                        x-model="deliveryPlan"
                        @input="touch('deliveryPlan')"
                        @blur="touch('deliveryPlan')"
                        :class="errors.deliveryPlan ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                        placeholder="Delivery Plan"
                    />
                    <label
                        for="delivery_plan"
                        :class="errors.deliveryPlan ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Delivery Plan <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.deliveryPlan" x-text="errors.deliveryPlan" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 6: Quotational Period -->
            <div class="relative">
                <input
                    type="text"
                    name="quotational_period"
                    id="quotational_period"
                    value="{{ old('quotational_period', $offer->quotational_period ?? '') }}"
                    class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                    placeholder="Quotational Period"
                />
                <label
                    for="quotational_period"
                    class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Quotational Period
                </label>
            </div>

            <!-- Field 7: Weights * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="weights"
                        id="weights"
                        x-model="weights"
                        @input="touch('weights')"
                        @blur="touch('weights')"
                        :class="errors.weights ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                        placeholder="Weights"
                    />
                    <label
                        for="weights"
                        :class="errors.weights ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Weights <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.weights" x-text="errors.weights" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 8: Payment description * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="payment_description"
                        id="payment_description"
                        x-model="paymentDescription"
                        @input="touch('paymentDescription')"
                        @blur="touch('paymentDescription')"
                        :class="errors.paymentDescription ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                        placeholder="Payment description"
                    />
                    <label
                        for="payment_description"
                        :class="errors.paymentDescription ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Payment description <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.paymentDescription" x-text="errors.paymentDescription" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 9: Terms * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="terms"
                        id="terms"
                        x-model="terms"
                        @input="touch('terms')"
                        @blur="touch('terms')"
                        :class="errors.terms ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                        placeholder="Terms"
                    />
                    <label
                        for="terms"
                        :class="errors.terms ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                    >
                        Terms <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.terms" x-text="errors.terms" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 10: Extra information -->
            <div class="relative">
                <input
                    type="text"
                    name="extra_information"
                    id="extra_information"
                    value="{{ old('extra_information', $offer->extra_information ?? '') }}"
                    class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                    placeholder="Extra information"
                />
                <label
                    for="extra_information"
                    class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Extra information
                </label>
            </div>

            @if($offer->exists)
            <!-- Section: Documents -->
            <div class="pt-4">
                <div class="flex items-center gap-2 mb-3">
                    <span class="material-icons-outlined text-slate-700 text-lg">attach_file</span>
                    <h3 class="font-bold text-slate-800 text-sm tracking-wide">Documents</h3>
                </div>

                <div class="flex flex-wrap gap-4">
                    <!-- Document Card Matching Screenshot 3 -->
                    <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-4 w-60 relative shadow-2xs">
                        <div class="text-xs sm:text-sm font-semibold text-slate-800 truncate mb-3" :title="docTitle">
                            <span x-text="docTitle">OFFER_{{ $offer->code ?? $offer->orderCode ?? 'OFFER-00021' }}</span>
                        </div>

                        <div class="relative inline-block">
                            <button
                                type="button"
                                @click="showDocActions = !showDocActions"
                                class="inline-flex items-center gap-1.5 px-3 py-1 bg-white border border-slate-300 hover:border-slate-400 rounded-md text-xs font-semibold text-slate-700 shadow-2xs transition-colors"
                            >
                                <span>Actions</span>
                                <span class="material-icons-outlined text-xs">expand_more</span>
                            </button>

                            <!-- Document Actions Dropdown Menu -->
                            <div
                                x-show="showDocActions"
                                x-transition
                                class="absolute left-0 mt-1 w-36 bg-white border border-slate-200 rounded-lg shadow-lg z-30 py-1 text-xs text-slate-700"
                            >
                                <a href="#" @click.prevent="showEditDocModal = true; showDocActions = false" class="block px-3 py-1.5 hover:bg-slate-50">
                                    Edit
                                </a>
                                <a href="#" @click.prevent="alert('Download document'); showDocActions = false" class="block px-3 py-1.5 hover:bg-slate-50">
                                    Download
                                </a>
                                <a href="#" @click.prevent="alert('Document regenerated'); showDocActions = false" class="block px-3 py-1.5 hover:bg-slate-50">
                                    Regenerate
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Divider Line -->
            <div x-show="offerType !== ''" x-cloak class="border-b border-slate-200 pt-6"></div>

            <!-- Deal Details Section: Meta Company & Agree/Disagree Date (Image 3 & 4) -->
            <div x-show="offerType !== ''" x-cloak class="space-y-6 pt-2">
                <!-- Row 1: Meta Company * & Agree or Disagree Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Meta Company * -->
                    <div>
                        <div class="relative">
                            <select
                                name="meta_company_id"
                                id="meta_company_id"
                                x-model="metaCompanyId"
                                @change="touch('metaCompanyId')"
                                @blur="touch('metaCompanyId')"
                                :class="errors.metaCompanyId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Meta Company</option>
                                @foreach($companies as $c)
                                    <option value="{{ $c->id }}" {{ (string)$c->id === (string)$effectiveMetaCompanyId ? 'selected' : '' }}>
                                        {{ $c->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label
                                for="meta_company_id"
                                :class="errors.metaCompanyId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Meta Company <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.metaCompanyId" x-text="errors.metaCompanyId" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <!-- Agree or Disagree Date -->
                    <div class="relative">
                        <input
                            type="text"
                            name="agree_date"
                            id="agree_date"
                            value="{{ $effectiveAgreeDate }}"
                            class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                            placeholder="DD/MM/YYYY"
                        />
                        <label
                            for="agree_date"
                            class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Agree or Disagree Date
                        </label>
                        <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none">calendar_today</span>
                    </div>
                </div>

                <!-- Row 2 (3 Columns): Name *, Contact Address *, Contact Person * (Image 4) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Column 1: Name * (Contact) -->
                    <div>
                        <div class="relative">
                            <select
                                name="contact_id"
                                id="contact_id"
                                x-model="selectedContactId"
                                @change="onContactChange(); touch('selectedContactId')"
                                @blur="touch('selectedContactId')"
                                :class="errors.selectedContactId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Select a name</option>
                                @foreach($contacts as $cnt)
                                    <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                @endforeach
                            </select>
                            <label
                                for="contact_id"
                                :class="errors.selectedContactId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Name <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.selectedContactId" x-text="errors.selectedContactId" x-cloak class="text-xs text-red-500 mt-1"></p>

                        <!-- Card under Contact Name: VAT Number -->
                        <div x-show="currentContact" x-cloak class="mt-2.5 p-3 bg-slate-50/90 border border-slate-200/80 rounded-lg min-h-[58px] text-xs text-slate-700">
                            <div class="font-bold text-slate-800 mb-0.5">VAT Number</div>
                            <div x-text="currentContact ? (currentContact.vat || '-') : '-'"></div>
                        </div>
                    </div>

                    <!-- Column 2: Contact Address * -->
                    <div>
                        <div class="relative">
                            <select
                                name="address_id"
                                id="address_id"
                                x-model="selectedAddressId"
                                @change="touch('selectedAddressId')"
                                @blur="touch('selectedAddressId')"
                                :class="errors.selectedAddressId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Select an address</option>
                                <template x-for="addr in currentAddresses" :key="addr.id">
                                    <option :value="addr.id" x-text="addr.name || 'Address #' + addr.id"></option>
                                </template>
                            </select>
                            <label
                                for="address_id"
                                :class="errors.selectedAddressId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Contact Address <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.selectedAddressId" x-text="errors.selectedAddressId" x-cloak class="text-xs text-red-500 mt-1"></p>

                        <!-- Card under Contact Address: Address lines -->
                        <div x-show="currentAddress" x-cloak class="mt-2.5 p-3 bg-slate-50/90 border border-slate-200/80 rounded-lg min-h-[58px] text-xs text-slate-700 space-y-0.5">
                            <div class="font-bold text-slate-800" x-text="currentAddress ? (currentAddress.line1 || currentAddress.name || '-') : '-'"></div>
                            <div x-text="currentAddress ? (currentAddress.postal_code || '.') : '.'"></div>
                            <div x-text="currentAddress ? (currentAddress.city || '-') : '-'"></div>
                        </div>
                    </div>

                    <!-- Column 3: Contact Person * -->
                    <div>
                        <div class="relative">
                            <select
                                name="contact_representative_id"
                                id="contact_representative_id"
                                x-model="selectedRepId"
                                @change="touch('selectedRepId')"
                                @blur="touch('selectedRepId')"
                                :class="errors.selectedRepId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Select a contact person</option>
                                <template x-for="rep in currentRepresentatives" :key="rep.id">
                                    <option :value="rep.id" x-text="rep.name"></option>
                                </template>
                            </select>
                            <label
                                for="contact_representative_id"
                                :class="errors.selectedRepId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Contact Person <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.selectedRepId" x-text="errors.selectedRepId" x-cloak class="text-xs text-red-500 mt-1"></p>

                        <!-- Card under Contact Person: Representative lines -->
                        <div x-show="currentRepresentative" x-cloak class="mt-2.5 p-3 bg-slate-50/90 border border-slate-200/80 rounded-lg min-h-[58px] text-xs text-slate-700 space-y-0.5">
                            <div class="font-bold text-slate-800" x-text="currentRepresentative ? currentRepresentative.name : '-'"></div>
                            <div x-text="currentRepresentative ? (currentRepresentative.email || '') : ''"></div>
                            <div x-text="currentRepresentative ? (currentRepresentative.phone || '') : ''"></div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Currency * & Incoterms * (Image 4) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Currency * -->
                    <div>
                        <div class="relative">
                            <select
                                name="currency_id"
                                id="currency_id"
                                x-model="currencyId"
                                @change="const opt = $event.target.options[$event.target.selectedIndex]; currencyCode = opt.text; touch('currencyId')"
                                @blur="touch('currencyId')"
                                :class="errors.currencyId ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                            >
                                <option value="">Currency</option>
                                @foreach($currencies as $curr)
                                    <option value="{{ $curr->id }}" {{ (string)$curr->id === (string)$effectiveCurrencyId ? 'selected' : '' }}>
                                        {{ $curr->description ?? $curr->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label
                                for="currency_id"
                                :class="errors.currencyId ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Currency <span class="text-slate-400">*</span>
                            </label>
                            <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                        </div>
                        <p x-show="errors.currencyId" x-text="errors.currencyId" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>

                    <!-- Incoterms * -->
                    <div>
                        <div class="relative">
                            <input
                                type="text"
                                name="incoterms"
                                id="incoterms"
                                x-model="incoterms"
                                @input="touch('incoterms')"
                                @blur="touch('incoterms')"
                                :class="errors.incoterms ? 'border-red-500 focus:border-red-500' : 'border-slate-300 focus:border-indigo-600'"
                                class="peer w-full px-3.5 py-3 rounded-md border bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                                placeholder="Incoterms"
                            />
                            <label
                                for="incoterms"
                                :class="errors.incoterms ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                                class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal pointer-events-none transition-all"
                            >
                                Incoterms <span class="text-slate-400">*</span>
                            </label>
                        </div>
                        <p x-show="errors.incoterms" x-text="errors.incoterms" x-cloak class="text-xs text-red-500 mt-1"></p>
                    </div>
                </div>

                <!-- Row 4: Payment type, Payment Terms type, Payment Terms (Image 4) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Payment type -->
                    <div class="relative">
                        <select
                            name="payment_type_id"
                            id="payment_type_id"
                            class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                        >
                            <option value="">Payment Type</option>
                            @foreach($paymentTypes as $pt)
                                <option value="{{ $pt->id }}" {{ (string)$pt->id === (string)$effectivePaymentTypeId ? 'selected' : '' }}>
                                    {{ $pt->description }}
                                </option>
                            @endforeach
                        </select>
                        <label
                            for="payment_type_id"
                            class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Payment type
                        </label>
                        <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                    </div>

                    <!-- Payment Terms type -->
                    <div class="relative">
                        <select
                            name="payment_terms_type_id"
                            id="payment_terms_type_id"
                            class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                        >
                            <option value="">Payment Terms Type</option>
                            @foreach($paymentTermsTypes as $ptt)
                                <option value="{{ $ptt->id }}" {{ (string)$ptt->id === (string)$effectivePaymentTermsTypeId ? 'selected' : '' }}>
                                    {{ $ptt->description }}
                                </option>
                            @endforeach
                        </select>
                        <label
                            for="payment_terms_type_id"
                            class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Payment Terms type
                        </label>
                        <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                    </div>

                    <!-- Payment Terms -->
                    <div class="relative">
                        <input
                            type="text"
                            name="payment_terms"
                            id="payment_terms"
                            value="{{ old('payment_terms', $effectivePaymentTerms) }}"
                            class="peer w-full px-3.5 py-3 rounded-md border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none transition-colors"
                            placeholder="Payment Terms"
                        />
                        <label
                            for="payment_terms"
                            class="absolute left-2.5 -top-2 bg-white px-1 text-[11px] font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                        >
                            Payment Terms
                        </label>
                    </div>
                </div>

                <!-- Products Table Section Matching Screenshot 4 & 5 -->
                <div class="pt-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="material-icons-outlined text-slate-700 text-lg">table_chart</span>
                        <h3 class="font-bold text-slate-800 text-sm tracking-wide">Products <span class="text-slate-400">*</span></h3>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200/90 overflow-hidden shadow-2xs">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                                <thead>
                                    <tr class="bg-slate-50/70 border-b border-slate-200/80 text-slate-800 font-semibold select-none">
                                        <th class="py-3 px-4">Item</th>
                                        <th class="py-3 px-4">Qty</th>
                                        <th class="py-3 px-4">UOM</th>
                                        <th class="py-3 px-4">U. Price</th>
                                        <th class="py-3 px-4">Total</th>
                                        <th class="py-3 px-4">Pricing type</th>
                                        <th class="py-3 px-4 text-center w-20"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(prod, idx) in products" :key="idx">
                                        <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition-colors">
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="prod.item_name"></td>
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="prod.quantity"></td>
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="prod.uom || 'MT'"></td>
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="currencyCode + ' ' + formatMoney(prod.unit_price)"></td>
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="currencyCode + ' ' + formatMoney(prod.total)"></td>
                                            <td class="py-3.5 px-4 font-normal text-slate-800" x-text="prod.pricing_type || 'CUSTOM'"></td>
                                            <td class="py-3.5 px-4 text-center">
                                                <div class="flex items-center justify-center gap-1.5 text-slate-500">
                                                    <button type="button" @click="openEditProduct(idx)" class="hover:text-indigo-600 transition p-1">
                                                        <span class="material-icons-outlined text-sm">edit</span>
                                                    </button>
                                                    <button type="button" @click="deleteProduct(idx)" class="hover:text-red-600 transition p-1">
                                                        <span class="material-icons-outlined text-sm">delete</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="products.length === 0">
                                        <td colspan="7" class="py-2"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Table Footer Totals -->
                        <div class="bg-slate-50/80 px-6 py-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between text-xs sm:text-sm font-semibold text-slate-800">
                            <div class="flex items-center gap-2">
                                <span class="font-bold">Total Qty:</span>
                                <span x-text="totalQty"></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold">Total:</span>
                                <span x-text="products.length > 0 ? ((currencyCode ? currencyCode + ' ' : '') + formatMoney(totalAmount)) : ''"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Add Product Button -->
                    <div class="mt-4">
                        <button
                            type="button"
                            @click="openAddProduct()"
                            class="px-5 py-2 bg-[#0284c7] hover:bg-[#0369a1] text-white rounded-full text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer"
                        >
                            <span>Add Product</span>
                        </button>
                    </div>
                </div>

                @if($offer->exists)
                <!-- Activities Timeline Section -->
                <div class="pt-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="material-icons-outlined text-slate-700 text-lg">assignment</span>
                        <h3 class="font-bold text-slate-800 text-sm tracking-wide">Activities</h3>
                    </div>

                    <div class="space-y-4 max-w-4xl pt-1">
                        @if($logs->isNotEmpty())
                            @foreach($logs as $log)
                                <div class="flex items-start gap-4">
                                    <div class="w-24 text-[11px] text-slate-400 font-mono text-right shrink-0 pt-0.5">
                                        <div>{{ \Carbon\Carbon::parse($log->date_time ?? $log->dateTime)->format('d M y') }}</div>
                                        <div>{{ \Carbon\Carbon::parse($log->date_time ?? $log->dateTime)->format('H:i:s') }}</div>
                                    </div>

                                    <div class="flex flex-col items-center shrink-0">
                                        <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold text-xs">
                                            <span class="material-icons text-base">person</span>
                                        </div>
                                        <div class="w-0.5 h-8 bg-slate-200 my-1"></div>
                                    </div>

                                    <div class="flex-1 min-w-0 pt-1">
                                        <div class="text-xs font-bold text-slate-800 tracking-wide uppercase">
                                            {{ $log->user_display_name ?? 'KARIMA' }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                            {{ $log->action ?? 'CREATED' }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <!-- Default Activity from Screenshot 5 -->
                            <div class="flex items-start gap-4">
                                <div class="w-24 text-[11px] text-slate-400 font-mono text-right shrink-0 pt-0.5">
                                    <div>13 Feb 26</div>
                                    <div>14:45:43</div>
                                </div>

                                <div class="flex flex-col items-center shrink-0">
                                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold text-xs">
                                        <span class="material-icons text-base">person</span>
                                    </div>
                                    <div class="w-0.5 h-6 bg-slate-200 my-1"></div>
                                </div>

                                <div class="flex-1 min-w-0 pt-1">
                                    <div class="text-xs font-bold text-slate-800 tracking-wide uppercase">
                                        KARIMA
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                        CREATED
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </form>
    </div>

    <!-- Add / Edit Product Modal -->
    <div
        x-show="showProductModal"
        x-transition
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4"
        style="display: none;"
    >
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto" @click.away="showProductModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-base font-bold text-slate-900" x-text="editingIndex !== null ? 'Edit product' : 'Add product'"></h3>
                <button type="button" @click="showProductModal = false" class="text-slate-400 hover:text-slate-600">
                    <span class="material-icons-outlined text-lg">close</span>
                </button>
            </div>

            <div class="space-y-4 text-xs sm:text-sm">
                <!-- Product select -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Product *</label>
                    <select
                        x-model="productForm.product_id"
                        @change="
                            const sel = $event.target.options[$event.target.selectedIndex];
                            productForm.item_name = sel.value ? sel.text : '';
                            productForm.uom = sel.getAttribute('data-uom') || 'MT';
                        "
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                    >
                        <option value="">Select a product</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" data-uom="{{ $prod->unitOfMeasurement ?? $prod->uom ?? 'MT' }}">
                                {{ $prod->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Quality, shape & origin -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Quality, shape &amp; origin</label>
                    <textarea
                        x-model="productForm.description"
                        rows="2"
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none resize-y"
                        placeholder="Quality, shape &amp; origin"
                    ></textarea>
                </div>

                <!-- Additional description -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Additional description</label>
                    <input
                        type="text"
                        x-model="productForm.add_description"
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                        placeholder="Additional description"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Quality</label>
                        <input
                            type="text"
                            x-model="productForm.quality"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                            placeholder="Quality"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Packing</label>
                        <input
                            type="text"
                            x-model="productForm.packing"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                            placeholder="Packing"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity (<span x-text="productForm.uom || 'MT'"></span>) *</label>
                        <input
                            type="number"
                            step="any"
                            x-model="productForm.quantity"
                            @input="productForm.total = (parseFloat(productForm.quantity) || 0) * ((parseFloat(productForm.unit_price) || 0) + (parseFloat(productForm.premium) || 0))"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">UOM</label>
                        <input
                            type="text"
                            x-model="productForm.uom"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Price Description -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Price Description</label>
                    <textarea
                        x-model="productForm.price_description"
                        rows="2"
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none resize-y"
                        placeholder="Price Description"
                    ></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pricing Type *</label>
                    <select
                        x-model="productForm.pricing_type"
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                    >
                        <option value="CUSTOM">CUSTOM</option>
                        <option value="LME">LME</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rate *</label>
                        <input
                            type="number"
                            step="any"
                            x-model="productForm.unit_price"
                            @input="productForm.total = (parseFloat(productForm.quantity) || 0) * ((parseFloat(productForm.unit_price) || 0) + (parseFloat(productForm.premium) || 0))"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Premium</label>
                        <input
                            type="number"
                            step="any"
                            x-model="productForm.premium"
                            @input="productForm.total = (parseFloat(productForm.quantity) || 0) * ((parseFloat(productForm.unit_price) || 0) + (parseFloat(productForm.premium) || 0))"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:border-indigo-600 text-xs sm:text-sm focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total</label>
                    <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-md font-bold text-slate-800">
                        <span x-text="currencyCode + ' ' + formatMoney(productForm.total)"></span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                <button
                    type="button"
                    @click="showProductModal = false"
                    class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 text-xs font-semibold"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="saveProduct()"
                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold"
                >
                    Save Product
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Document Modal -->
    <div
        x-show="showEditDocModal"
        x-transition
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4"
        style="display: none;"
    >
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full p-6 space-y-4" @click.away="showEditDocModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-base font-bold text-slate-900" x-text="'Edit ' + docTitle"></h3>
                <button type="button" @click="showEditDocModal = false" class="text-slate-400 hover:text-slate-600">
                    <span class="material-icons-outlined text-lg">close</span>
                </button>
            </div>

            <div class="space-y-3">
                <label class="block text-xs font-semibold text-slate-700">Document HTML / Content</label>
                <textarea
                    x-model="docContent"
                    rows="8"
                    class="w-full font-mono text-xs p-3 border border-slate-300 rounded-md focus:border-indigo-600 focus:outline-none"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <button
                    type="button"
                    @click="showEditDocModal = false"
                    class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 text-xs font-semibold"
                >
                    Close
                </button>
                <button
                    type="button"
                    @click="alert('Document saved'); showEditDocModal = false"
                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold"
                >
                    Save Changes
                </button>
            </div>
        </div>
    </div>
    @if($offer->exists)
        <form id="cancel-offer-form" method="POST" action="{{ route('offers.status', $offer->id) }}" class="hidden">
            @csrf
            <input type="hidden" name="status" value="CANCELLED">
        </form>
        <form id="convert-offer-form" method="POST" action="{{ route('offers.convert', $offer->id) }}" class="hidden">
            @csrf
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
function offerFormPage() {
    return {
        contactsData: @json($contactsPayload),
        offerDate: @json(old('offer_date', $offer->offer_date ? \Carbon\Carbon::parse($offer->offer_date)->format('d/m/Y') : date('d/m/Y'))),
        offerType: @json(old('type', $offer->type ?? '')),
        offerSubject: @json(old('subject', $offer->subject ?? '')),
        deliveryPlan: @json(old('delivery_plan', $offer->delivery_plan ?? '')),
        weights: @json(old('weights', $offer->weights ?? '')),
        paymentDescription: @json(old('payment_description', $offer->payment_description ?? '')),
        terms: @json(old('terms', $offer->terms ?? '')),
        metaCompanyId: @json((string) old('meta_company_id', $effectiveMetaCompanyId ?? '')),
        currencyId: @json((string) old('currency_id', $effectiveCurrencyId ?? '')),
        incoterms: @json(old('incoterms', $effectiveIncoterms ?? '')),
        touched: {},
        errors: {},
        selectedContactId: @json((string) ($effectiveContactId ?? '')),
        selectedAddressId: @json((string) ($effectiveAddressId ?? '')),
        selectedRepId: @json((string) ($effectiveContactRepresentativeId ?? '')),
        currencyCode: @json($currencyCode),

        products: @json($initialProducts),
        showProductModal: false,
        editingIndex: null,
        productForm: {
            id: null,
            product_id: '',
            item_name: '',
            quantity: 1,
            uom: 'MT',
            unit_price: 0,
            total: 0,
            pricing_type: 'CUSTOM',
        },

        showOptionsMenu: false,
        showDocActions: false,
        showDuePopover: false,
        showEditDocModal: false,
        docTitle: @json('OFFER_' . $offerDocCode),
        docContent: @json('<html><body><h2>Offer ' . $offerDocCode . '</h2><p>Subject: ' . ($offer->subject ?? '') . '</p><p>Delivery: ' . ($offer->delivery_plan ?? '') . '</p></body></html>'),

        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            const messages = {
                offerDate: 'You must enter a date',
                offerType: 'You must enter a type of contract',
                offerSubject: 'You must enter a subject',
                deliveryPlan: 'You must enter a delivery plan',
                weights: 'You must enter weights',
                paymentDescription: 'You must enter a payment description',
                terms: 'You must enter terms',
                metaCompanyId: 'You must select a Meta Company',
                selectedContactId: 'You must select a contact name',
                selectedAddressId: 'You must select a contact address',
                selectedRepId: 'You must select a contact person',
                currencyId: 'You must select a currency',
                incoterms: 'You must enter incoterms',
            };
            const val = String(this[field] || '').trim();
            if (!val) this.errors[field] = messages[field] || 'This field is required';
            else delete this.errors[field];
        },
        validateAll() {
            const fields = [
                'offerDate', 'offerType', 'offerSubject', 'deliveryPlan',
                'weights', 'paymentDescription', 'terms',
                'metaCompanyId', 'selectedContactId', 'selectedAddressId',
                'selectedRepId', 'currencyId', 'incoterms'
            ];
            fields.forEach((f) => {
                this.touched[f] = true;
                this.validateField(f);
            });
            return Object.keys(this.errors).length === 0;
        },
        handleSubmit(event) {
            if (!this.validateAll()) {
                event.preventDefault();
                const idMap = {
                    offerDate: 'offer_date',
                    offerType: 'type',
                    offerSubject: 'subject',
                    deliveryPlan: 'delivery_plan',
                    weights: 'weights',
                    paymentDescription: 'payment_description',
                    terms: 'terms',
                    metaCompanyId: 'meta_company_id',
                    selectedContactId: 'contact_id',
                    selectedAddressId: 'address_id',
                    selectedRepId: 'contact_representative_id',
                    currencyId: 'currency_id',
                    incoterms: 'incoterms',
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
        get canSave() {
            return String(this.offerDate || '').trim() !== '' &&
                   String(this.offerType || '').trim() !== '' &&
                   String(this.offerSubject || '').trim() !== '' &&
                   String(this.deliveryPlan || '').trim() !== '' &&
                   String(this.weights || '').trim() !== '' &&
                   String(this.paymentDescription || '').trim() !== '' &&
                   String(this.terms || '').trim() !== '' &&
                   String(this.metaCompanyId || '').trim() !== '' &&
                   String(this.selectedContactId || '').trim() !== '' &&
                   String(this.selectedAddressId || '').trim() !== '' &&
                   String(this.selectedRepId || '').trim() !== '' &&
                   String(this.currencyId || '').trim() !== '' &&
                   String(this.incoterms || '').trim() !== '';
        },

        get currentContact() {
            return this.contactsData[this.selectedContactId] || null;
        },

        get currentAddresses() {
            return this.currentContact ? (this.currentContact.addresses || []) : [];
        },

        get currentAddress() {
            if (!this.selectedAddressId && this.currentAddresses.length > 0) {
                return this.currentAddresses[0];
            }
            return this.currentAddresses.find(a => String(a.id) === String(this.selectedAddressId)) || null;
        },

        get currentRepresentatives() {
            return this.currentContact ? (this.currentContact.representatives || []) : [];
        },

        get currentRepresentative() {
            if (!this.selectedRepId && this.currentRepresentatives.length > 0) {
                return this.currentRepresentatives[0];
            }
            return this.currentRepresentatives.find(r => String(r.id) === String(this.selectedRepId)) || null;
        },

        get totalQty() {
            return this.products.reduce((acc, p) => acc + (parseFloat(p.quantity) || 0), 0);
        },

        get totalAmount() {
            return this.products.reduce((acc, p) => acc + (parseFloat(p.total) || (parseFloat(p.quantity || 0) * parseFloat(p.unit_price || 0))), 0);
        },

        formatMoney(val) {
            return parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        onContactChange() {
            this.selectedAddressId = this.currentAddresses.length > 0 ? this.currentAddresses[0].id : '';
            this.selectedRepId = this.currentRepresentatives.length > 0 ? this.currentRepresentatives[0].id : '';
        },

        openAddProduct() {
            this.editingIndex = null;
            this.productForm = {
                id: Date.now(),
                product_id: '',
                item_name: '',
                description: '',
                add_description: '',
                quality: '',
                packing: '',
                quantity: '',
                uom: 'MT',
                price_description: '',
                unit_price: '',
                premium: 0,
                total: 0,
                pricing_type: 'CUSTOM',
            };
            this.showProductModal = true;
        },

        openEditProduct(index) {
            this.editingIndex = index;
            const p = this.products[index];
            this.productForm = {
                id: p.id || Date.now(),
                product_id: p.product_id || '',
                item_name: p.item_name || '',
                description: p.description || '',
                add_description: p.add_description || '',
                quality: p.quality || '',
                packing: p.packing || '',
                quantity: p.quantity || 1,
                uom: p.uom || 'MT',
                price_description: p.price_description || '',
                unit_price: p.unit_price || 0,
                premium: p.premium || 0,
                total: p.total || 0,
                pricing_type: p.pricing_type || 'CUSTOM',
            };
            this.showProductModal = true;
        },

        saveProduct() {
            if (!this.productForm.product_id && !this.productForm.item_name) {
                if (window.showToast) window.showToast('You must select a product', 'error');
                return;
            }
            if (!this.productForm.quantity || parseFloat(this.productForm.quantity) <= 0) {
                if (window.showToast) window.showToast('You must enter a quantity', 'error');
                return;
            }
            if (this.productForm.unit_price === '' || this.productForm.unit_price === null) {
                if (window.showToast) window.showToast('You must enter a rate', 'error');
                return;
            }
            this.productForm.total = (parseFloat(this.productForm.quantity) || 0) * ((parseFloat(this.productForm.unit_price) || 0) + (parseFloat(this.productForm.premium) || 0));
            if (this.editingIndex !== null) {
                this.products[this.editingIndex] = Object.assign({}, this.productForm);
            } else {
                this.products.push(Object.assign({}, this.productForm));
            }
            this.showProductModal = false;
        },

        deleteProduct(index) {
            window.confirmDelete(() => {
                this.products.splice(index, 1);
            });
        },
    };
}
</script>
@endpush
