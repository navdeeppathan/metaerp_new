@extends('layouts.app')

@section('title', ($type ? $type->description : 'New CompanyType') . ' - Company Type Detail')

@section('content')
<div class="space-y-6" x-data="companyTypeFormPage()">
    <!-- Top Header: Back Link, Title, Subtitle, Remove & Save Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div>
            <a href="{{ route('settings.companyTypes') }}" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-slate-900 text-xs font-semibold transition-colors select-none">
                <span class="material-icons-outlined text-base">arrow_back</span>
                <span>Company Types</span>
            </a>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 mt-1.5 tracking-tight">
                {{ $type ? $type->description : 'New CompanyType' }}
            </h1>
            <div class="text-xs text-slate-500 mt-0.5 font-normal">Company Type Detail</div>
        </div>

        <div class="flex items-center gap-3">
            @fullAccess('SYSTEM_SETTINGS')
            @if($type)
            <!-- Remove Button with Trash Icon Matching Screenshot -->
            <form action="{{ route('settings.companyTypes.destroy', $type->id) }}" method="POST" class="inline">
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
                    form="companyTypeForm" 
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
            <form id="companyTypeForm" 
                  method="POST" 
                  action="{{ $type ? route('settings.companyTypes.update', $type->id) : route('settings.companyTypes.store') }}" 
                  novalidate
                  @submit="handleSubmit($event)"
                  class="space-y-6">
                @csrf
                @if($type)
                    @method('PUT')
                @endif

                <!-- Field: Name * -->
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
                               @input="handleNameInput($event)"
                               @blur="touch('name')"
                               class="w-full text-sm text-slate-800 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    </div>
                    <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-red-500 mt-1"></p>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function companyTypeFormPage() {
    return {
        name: @json(old('name', $type->description ?? '')),
        touched: {},
        errors: {},
        handleNameInput(event) {
            const cleaned = (event.target.value || '').replace(/[0-9]/g, '');
            if (cleaned !== event.target.value) event.target.value = cleaned;
            this.name = cleaned;
            this.touch('name');
        },
        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            if (field === 'name') {
                const v = (this.name || '').trim();
                if (!v) this.errors.name = 'You must enter a company type name';
                else if (/[0-9]/.test(v) || !/^[A-Za-z\s\-_&().\/]+$/.test(v)) this.errors.name = 'The company type name must contain only letters (no numbers)';
                else if (v.length < 2) this.errors.name = 'The company type name must be at least 2 characters';
                else delete this.errors.name;
            }
        },
        get isFormValid() {
            const v = (this.name || '').trim();
            return v.length >= 2 && /^[A-Za-z\s\-_&().\/]+$/.test(v);
        },
        handleSubmit(event) {
            this.touch('name');
            if (Object.keys(this.errors).length > 0) {
                event.preventDefault();
                const el = document.getElementById('name');
                if (el) el.focus();
                if (window.showToast && this.errors.name) {
                    window.showToast(this.errors.name, 'error');
                }
            }
        },
    };
}
</script>
@endpush
@endsection
