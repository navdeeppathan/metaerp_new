@extends('layouts.app')

@section('title', ($paymentType ? $paymentType->description : 'New PaymentType') . ' - Payment Type Detail')

@section('content')
<div class="space-y-6" x-data="paymentTypeFormPage()">
    <!-- Top Header: Back Link, Title, Subtitle, Remove & Save Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div>
            <a href="{{ route('settings.paymentTypes') }}" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-slate-900 text-xs font-semibold transition-colors select-none">
                <span class="material-icons-outlined text-base">arrow_back</span>
                <span>Payment Types</span>
            </a>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 mt-1.5 tracking-tight">
                {{ $paymentType ? $paymentType->description : 'New PaymentType' }}
            </h1>
            <div class="text-xs text-slate-500 mt-0.5 font-normal">Payment Type Detail</div>
        </div>

        <div class="flex items-center gap-3">
            @fullAccess('SYSTEM_SETTINGS')
            @if($paymentType)
            <!-- Remove Button with Trash Icon Matching Screenshot -->
            <form action="{{ route('settings.paymentTypes.destroy', $paymentType->id) }}" method="POST" class="inline">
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
                    form="paymentTypeForm" 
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

    <!-- FusePageCarded Card Container -->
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

        <!-- Form Content -->
        <div class="p-6 sm:p-8 max-w-4xl">
            <form id="paymentTypeForm" 
                  method="POST" 
                  action="{{ $paymentType ? route('settings.paymentTypes.update', $paymentType->id) : route('settings.paymentTypes.store') }}" 
                  novalidate
                  @submit="handleSubmit($event)"
                  class="space-y-6">
                @csrf
                @if($paymentType)
                    @method('PUT')
                @endif

                <!-- Field: Description * -->
                <div>
                    <div :class="errors.description ? 'border-red-500 focus-within:border-red-500' : 'border-slate-300 focus-within:border-indigo-600'"
                         class="relative border rounded-md px-3.5 pt-3 pb-2.5 bg-white shadow-2xs transition">
                        <label :class="errors.description ? 'text-red-500' : 'text-slate-500'"
                               class="absolute -top-2 left-3 bg-white px-1 text-[11px] font-medium leading-none select-none">
                            Description *
                        </label>
                        <input type="text" 
                               name="description" 
                               id="description"
                               x-model="description"
                               @input="handleDescInput($event)"
                               @blur="touch('description')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.description" x-text="errors.description" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function paymentTypeFormPage() {
    return {
        description: @json(old('description', $paymentType->description ?? '')),
        touched: {},
        errors: {},
        handleDescInput(event) {
            const cleaned = (event.target.value || '').replace(/[^A-Za-z\s]/g, '');
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this.description = cleaned;
            this.touch('description');
        },
        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            if (field === 'description') {
                const v = (this.description || '').trim();
                if (!v) this.errors.description = 'You must enter a description';
                else if (!/^[A-Za-z\s]+$/.test(v)) this.errors.description = 'The description must contain only letters (no numbers or special characters)';
                else if (v.length < 2) this.errors.description = 'The payment type description must be at least 2 characters';
                else delete this.errors.description;
            }
        },
        get isFormValid() {
            const v = (this.description || '').trim();
            return v.length >= 2 && /^[A-Za-z\s]+$/.test(v);
        },
        handleSubmit(event) {
            this.touch('description');
            if (Object.keys(this.errors).length > 0) {
                event.preventDefault();
                const el = document.getElementById('description');
                if (el) el.focus();
                if (window.showToast && this.errors.description) {
                    window.showToast(this.errors.description, 'error');
                }
            }
        },
    };
}
</script>
@endpush
@endsection
