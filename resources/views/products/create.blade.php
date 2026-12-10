@extends('layouts.app')

@section('title', $product->exists ? $product->name : 'New Product')

@section('content')
<div class="space-y-4 max-w-7xl mx-auto pb-12" x-data="productFormPage()">
    <!-- Back Link & Header -->
    <div>
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 text-sm font-medium transition-colors mb-3">
            <span class="material-icons-outlined text-base">arrow_back</span>
            <span>Products</span>
        </a>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0e1726] tracking-tight">
                    {{ $product->exists ? $product->name : 'New Product' }}
                </h1>
                <p class="text-xs text-slate-500 font-normal mt-0.5">Product Detail</p>
            </div>

            <!-- Top Actions -->
            <div class="flex items-center gap-3">
                @if($product->exists)
                    <!-- Remove Button with Trash Icon -->
                    <form id="delete-form" method="POST" action="{{ route('products.destroy', $product->id) }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#4f46e5] hover:bg-[#4338ca] text-white text-sm font-semibold rounded-full shadow-xs transition-colors"
                        >
                            <span class="material-icons-outlined text-base">delete</span>
                            <span>Remove</span>
                        </button>
                    </form>
                @endif

                <!-- Save Button -->
                @fullAccess('PRODUCT')
                <button
                    type="submit"
                    form="product-form"
                    :disabled="isEdit && !dirty"
                    :class="(isEdit && !dirty)
                        ? 'bg-slate-200 text-slate-400 cursor-not-allowed'
                        : (canSave ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white cursor-pointer' : 'bg-[#4f46e5]/60 hover:bg-[#4f46e5] text-white cursor-pointer')"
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
                class="text-blue-600 font-semibold border-b-2 border-blue-600 pb-2.5 -mb-[1px] focus:outline-none"
            >
                Basic Info
            </button>
        </div>

        <!-- Form Elements -->
        <form
            id="product-form"
            method="POST"
            action="{{ $product->exists ? route('products.update', $product->id) : route('products.store') }}"
            novalidate
            @submit="handleSubmit($event)"
            @input="dirty = true"
            @change="dirty = true"
            class="pt-6 space-y-6 max-w-4xl"
        >
            @csrf
            @if($product->exists)
                @method('PUT')
            @endif

            <!-- Field 1: Name * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="name"
                        id="name"
                        x-model="name"
                        @input="touch('name')"
                        @blur="touch('name')"
                        :class="errors.name ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-indigo-600 focus:ring-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none focus:ring-1 transition-colors"
                        placeholder=" "
                    />
                    <label
                        for="name"
                        :class="errors.name ? 'text-red-500' : 'text-indigo-600'"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                    >
                        Name <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field: Active Checkbox -->
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="active" value="0">
                <input
                    type="checkbox"
                    name="active"
                    id="active"
                    value="1"
                    {{ old('active', $product->exists ? $product->active : true) ? 'checked' : '' }}
                    class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                />
                <label for="active" class="text-sm font-normal text-slate-800 cursor-pointer select-none">
                    Active
                </label>
            </div>

            <!-- Field 2: Category * -->
            <div>
                <div class="relative">
                    <select
                        name="category"
                        id="category"
                        x-model="category"
                        @change="touch('category')"
                        @blur="touch('category')"
                        :class="errors.category ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors appearance-none cursor-pointer"
                    >
                        <option value="">Select Category</option>
                        @foreach(['COMMODITIES', 'RESIDUES'] as $cat)
                            <option value="{{ $cat }}" {{ old('category', $product->category ?? $product->productCategory) === $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                    <label
                        for="category"
                        :class="errors.category ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                    >
                        Category <span class="text-slate-400">*</span>
                    </label>
                    <span class="material-icons-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">arrow_drop_down</span>
                </div>
                <p x-show="errors.category" x-text="errors.category" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 3: Symbol -->
            <div class="relative">
                <input
                    type="text"
                    name="symbol"
                    id="symbol"
                    value="{{ old('symbol', $product->symbol ?? $product->chemicalFormula) }}"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                    placeholder=" "
                />
                <label
                    for="symbol"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Symbol
                </label>
            </div>

            <!-- Field 4: Code -->
            <div class="relative">
                <input
                    type="text"
                    name="code"
                    id="code"
                    value="{{ old('code', $product->code) }}"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                    placeholder=" "
                />
                <label
                    for="code"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Code
                </label>
            </div>

            <!-- Field 5: HS Code -->
            <div class="relative">
                <input
                    type="text"
                    name="hsCode"
                    id="hsCode"
                    value="{{ old('hsCode', $product->hsCode ?? $product->hs_code) }}"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                    placeholder=" "
                />
                <label
                    for="hsCode"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    HS Code
                </label>
            </div>

            <!-- Field 6: Basel Code Annex IX -->
            <div class="relative">
                <input
                    type="text"
                    name="basel_code"
                    id="basel_code"
                    value="{{ old('basel_code', $product->basel_code ?? $product->base_code_annexix) }}"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                    placeholder=" "
                />
                <label
                    for="basel_code"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Basel Code Annex IX
                </label>
            </div>

            <!-- Field 7: UOM * -->
            <div>
                <div class="relative">
                    <input
                        type="text"
                        name="uom"
                        id="uom"
                        x-model="uom"
                        @input="touch('uom')"
                        @blur="touch('uom')"
                        :class="errors.uom ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-indigo-600'"
                        class="peer w-full px-3.5 py-3 rounded border bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                        placeholder=" "
                    />
                    <label
                        for="uom"
                        :class="errors.uom ? 'text-red-500' : 'text-slate-500 peer-focus:text-indigo-600'"
                        class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal pointer-events-none transition-all"
                    >
                        UOM <span class="text-slate-400">*</span>
                    </label>
                </div>
                <p x-show="errors.uom" x-text="errors.uom" x-cloak class="text-xs text-red-500 mt-1"></p>
            </div>

            <!-- Field 8: EC List Of Wastes -->
            <div class="relative">
                <input
                    type="text"
                    name="ec_waste_code"
                    id="ec_waste_code"
                    value="{{ old('ec_waste_code', $product->ec_waste_code ?? $product->eu_list_of_wastes) }}"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors"
                    placeholder=" "
                />
                <label
                    for="ec_waste_code"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    EC List Of Wastes
                </label>
            </div>

            <!-- Field 9: Item Specification -->
            <div class="relative">
                <textarea
                    name="description"
                    id="description"
                    rows="4"
                    class="peer w-full px-3.5 py-3 rounded border border-slate-300 focus:border-indigo-600 bg-white text-slate-800 text-sm focus:outline-none transition-colors resize-y"
                    placeholder=" "
                >{{ old('description', $product->description ?? $product->item_specification) }}</textarea>
                <label
                    for="description"
                    class="absolute left-2.5 -top-2.5 bg-white px-1 text-xs font-normal text-slate-500 peer-focus:text-indigo-600 pointer-events-none transition-all"
                >
                    Item Specification
                </label>
            </div>
        </form>

        <!-- Activities Section (Only for existing products) -->
        @if($product->exists)
            <div class="mt-10 pt-6 border-t border-slate-200 max-w-4xl">
                <div class="flex items-center gap-2 mb-4">
                    <span class="material-icons-outlined text-slate-600 text-lg">assignment</span>
                    <h3 class="font-bold text-slate-800 text-sm tracking-wide">Activities</h3>
                </div>

                <div class="space-y-4">
                    <!-- Activity Item: Created -->
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center shrink-0">
                            <span class="material-icons text-base">person</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-[11px] text-slate-400 font-mono">
                                {{ $product->created_at ? $product->created_at->format('d M y H:i:s') : '17 Oct 25 20:12:08' }}
                            </div>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="text-sm font-semibold text-slate-800">Doga</span>
                                <span class="text-xs font-medium text-slate-500">CREATED</span>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Item: Updated (if modified) -->
                    @if($product->updated_at && $product->created_at && $product->updated_at > $product->created_at)
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                                <span class="material-icons text-base">edit</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-[11px] text-slate-400 font-mono">
                                    {{ $product->updated_at->format('d M y H:i:s') }}
                                </div>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-sm font-semibold text-slate-800">{{ Auth::user()->name ?? 'Root' }}</span>
                                    <span class="text-xs font-medium text-indigo-600">UPDATED</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function productFormPage() {
    return {
        isEdit: @json($product->exists),
        dirty: false,
        name: @json(old('name', $product->name ?? '')),
        category: @json(old('category', $product->category ?? $product->productCategory ?? '')),
        uom: @json(old('uom', $product->unitOfMeasurement ?? $product->uom ?? 'MT')),
        touched: {},
        errors: {},
        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },
        validateField(field) {
            if (field === 'name') {
                const v = (this.name || '').trim();
                if (!v) this.errors.name = 'You must enter a product name';
                else if (v.length < 2) this.errors.name = 'The product name must be at least 2 characters';
                else delete this.errors.name;
            } else if (field === 'category') {
                const v = (this.category || '').trim();
                if (!v) this.errors.category = 'You must select a category';
                else delete this.errors.category;
            } else if (field === 'uom') {
                const v = (this.uom || '').trim();
                if (!v) this.errors.uom = 'You must enter an UOM';
                else delete this.errors.uom;
            }
        },
        validateAll() {
            ['name', 'category', 'uom'].forEach((f) => {
                this.touched[f] = true;
                this.validateField(f);
            });
            return Object.keys(this.errors).length === 0;
        },
        get canSave() {
            const valid = (this.name || '').trim().length >= 2 &&
                          (this.category || '').trim().length > 0 &&
                          (this.uom || '').trim().length > 0;
            return this.isEdit ? (valid && this.dirty) : valid;
        },
        handleSubmit(event) {
            if (!this.validateAll()) {
                event.preventDefault();
                const firstKey = ['name', 'category', 'uom'].find((k) => this.errors[k]);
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
