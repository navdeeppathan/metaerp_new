<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Address;
use App\Models\Representative;
use App\Models\Product;
use App\Models\Currency;
use App\Models\PaymentType;
use App\Models\PaymentTermsType;
use App\Models\Deal;
use App\Models\DealProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class WebOfferController extends Controller
{
    public function index(Request $request)
    {
        $query = Offer::query();

        $search = $request->input('q') ?? $request->input('search');
        if (!empty($search)) {
            $query->where(function($sub) use ($search) {
                $sub->where('id', 'like', "%{$search}%");

                $columns = ['subject', 'code', 'order_code', 'orderCode', 'contract_code', 'contract_order_code_when_promoted', 'status', 'type'];
                foreach ($columns as $column) {
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasColumn('offer', $column)) {
                            $sub->orWhere($column, 'like', "%{$search}%");
                        }
                    } catch (\Throwable $e) {
                        // fallback if schema inspection fails
                    }
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $codeCol = \Illuminate\Support\Facades\Schema::hasColumn('offer', 'order_code') ? 'order_code' : 'code';
        $contractCodeCol = \Illuminate\Support\Facades\Schema::hasColumn('offer', 'contract_order_code_when_promoted')
            ? 'contract_order_code_when_promoted'
            : 'contract_code';
        $allowedSorts = [
            'id' => 'id',
            'status' => 'status',
            'type' => 'type',
            'subject' => 'subject',
            'code' => $codeCol,
            'contract_code' => $contractCodeCol,
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $offers = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();
        return view('offers.index', compact('offers', 'sort', 'dir'));
    }

    public function create()
    {
        $offer = new Offer();
        $offer->type = '';
        $offer->status = 'OPEN';

        $companies = Company::where('active', true)->orderBy('name')->get();
        $contacts = Contact::where('active', true)->with(['addresses', 'addresses.representatives'])->orderBy('name')->get();
        $currencies = Currency::orderBy('description')->get();
        $paymentTypes = PaymentType::orderBy('description')->get();
        $paymentTermsTypes = PaymentTermsType::orderBy('description')->get();
        $products = Product::where('active', 1)->orWhereNull('active')->orderBy('name')->get();
        $logs = collect();

        $contactsPayload = $this->formatContactsPayload($contacts);

        return view('offers.create', compact(
            'offer', 'companies', 'contacts', 'contactsPayload',
            'currencies', 'paymentTypes', 'paymentTermsTypes', 'products', 'logs'
        ));
    }

    public function show($id)
    {
        $offer = Offer::findOrFail($id);

        $companies = Company::where('active', true)->orderBy('name')->get();
        $contacts = Contact::where('active', true)->with(['addresses', 'addresses.representatives'])->orderBy('name')->get();
        $currencies = Currency::orderBy('description')->get();
        $paymentTypes = PaymentType::orderBy('description')->get();
        $paymentTermsTypes = PaymentTermsType::orderBy('description')->get();
        $products = Product::where('active', 1)->orWhereNull('active')->orderBy('name')->get();

        try {
            $colDataId = \Illuminate\Support\Facades\Schema::hasColumn('logs', 'data_id') ? 'data_id' : 'dataId';
            $colDateTime = \Illuminate\Support\Facades\Schema::hasColumn('logs', 'date_time') ? 'date_time' : 'dateTime';
            $logs = DB::table('logs')
                ->where('module', 'OFFER')
                ->where($colDataId, $offer->id)
                ->orderBy($colDateTime, 'desc')
                ->get();
        } catch (\Throwable $e) {
            $logs = collect();
        }

        $contactsPayload = $this->formatContactsPayload($contacts);

        return view('offers.create', compact(
            'offer', 'companies', 'contacts', 'contactsPayload',
            'currencies', 'paymentTypes', 'paymentTermsTypes', 'products', 'logs'
        ));
    }

    protected function formatContactsPayload($contacts)
    {
        return $contacts->mapWithKeys(function($contact) {
            $addresses = $contact->addresses ?? collect();

            $representatives = collect();
            foreach ($addresses as $addr) {
                if ($addr->representatives && $addr->representatives->isNotEmpty()) {
                    $representatives = $representatives->merge($addr->representatives);
                }
            }

            return [
                $contact->id => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'vat' => $contact->vat ?? '',
                    'addresses' => $addresses->map(function($addr) {
                        return [
                            'id' => $addr->id,
                            'name' => $addr->address_name ?? $addr->addressName ?? 'Address #' . $addr->id,
                            'line1' => $addr->address_line1 ?? $addr->addressLine1 ?? '',
                            'postal_code' => $addr->postal_code ?? $addr->postalCode ?? '',
                            'city' => $addr->city ?? '',
                        ];
                    })->values()->all(),
                    'representatives' => $representatives->unique('id')->map(function($rep) {
                        return [
                            'id' => $rep->id,
                            'name' => $rep->name,
                            'email' => $rep->email ?? '',
                            'phone' => $rep->phone ?? '',
                        ];
                    })->values()->all(),
                ]
            ];
        })->all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'offer_date' => 'required|string',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'delivery_plan' => 'required|string',
            'quotational_period' => 'nullable|string',
            'weights' => 'required|string',
            'payment_description' => 'required|string',
            'terms' => 'required|string',
            'extra_information' => 'nullable|string',
            'meta_company_id' => 'required|exists:companies,id',
            'contact_id' => 'required|exists:contacts,id',
            'address_id' => 'required',
            'contact_representative_id' => 'required',
            'currency_id' => 'required|exists:currency,id',
            'incoterms' => 'required|string',
        ], [
            'type.required' => 'You must enter a type of contract',
            'offer_date.required' => 'You must enter a date',
            'subject.required' => 'You must enter a subject',
            'delivery_plan.required' => 'You must enter a delivery plan',
            'weights.required' => 'You must enter weights',
            'payment_description.required' => 'You must enter a payment description',
            'terms.required' => 'You must enter terms',
            'meta_company_id.required' => 'You must select a Meta Company',
            'contact_id.required' => 'You must select a contact name',
            'address_id.required' => 'You must select a contact address',
            'contact_representative_id.required' => 'You must select a contact person',
            'currency_id.required' => 'You must select a currency',
            'incoterms.required' => 'You must enter incoterms',
        ]);

        $maxId = Offer::max('id') ?? 21;
        $nextId = $maxId + 1;
        $code = 'OFFER-' . str_pad((string)$nextId, 5, '0', STR_PAD_LEFT);

        $offer = new Offer();
        $offer->id = $nextId;
        $offer->status = 'OPEN';
        $offer->type = $validated['type'];
        $offer->subject = $validated['subject'];
        $offer->order_code = $code;
        if ($request->filled('offer_date')) {
            $offer->due_date = date('Y-m-d H:i:s', strtotime(str_replace('/', '-', $request->input('offer_date'))));
        } else {
            $offer->due_date = now();
        }
        $offer->description = $validated['description'] ?? null;
        $offer->internal_notes = $validated['internal_notes'] ?? null;
        $offer->delivery_plan = $validated['delivery_plan'] ?? null;
        $offer->quotational_period = $validated['quotational_period'] ?? null;
        $offer->weights = $validated['weights'] ?? null;
        $offer->payment_description = $validated['payment_description'] ?? null;
        $offer->payment_terms = $request->input('payment_terms') ?? null;
        $offer->terms = $validated['terms'] ?? null;
        $offer->extra_information = $validated['extra_information'] ?? null;
        $offer->active = true;
        $offer->version = 0;

        $offer->save();

        // Create associated Deal
        try {
            $deal = new Deal();
            $deal->dollar_convertion_rate = 1.0;
            $deal->meta_company_id = $request->input('meta_company_id');
            $deal->contact_id = $request->input('contact_id');
            $deal->address_id = $request->input('address_id');
            $deal->contact_representative_id = $request->input('contact_representative_id');
            $deal->currency_id = $request->input('currency_id');
            $deal->incoterms = $request->input('incoterms');
            $deal->payment_type_id = $request->input('payment_type_id');
            $deal->payment_terms_type_id = $request->input('payment_terms_type_id');
            $deal->payment_terms = $request->input('payment_terms');
            if ($request->filled('agree_date')) {
                $deal->payment_date = date('Y-m-d H:i:s', strtotime(str_replace('/', '-', $request->input('agree_date'))));
            }
            $deal->offer_id = $offer->id;
            $deal->save();

            if (strtoupper($offer->type) === 'BUY') {
                $offer->purchase_id = $deal->id;
            } else {
                $offer->sale_id = $deal->id;
            }
            $offer->save();

            // Deal products
            if ($request->has('products_json')) {
                $productsList = is_string($request->input('products_json'))
                    ? json_decode($request->input('products_json'), true)
                    : $request->input('products_json');
                if (is_array($productsList)) {
                    foreach ($productsList as $p) {
                        $qty = (float)($p['quantity'] ?? 0);
                        $price = (float)($p['unit_price'] ?? 0);
                        $premium = (float)($p['premium'] ?? 0);
                        $total = (float)($p['total'] ?? ($qty * ($price + $premium)));

                        $dp = new DealProduct();
                        $dp->product_id = !empty($p['product_id']) ? $p['product_id'] : null;
                        $dp->quantity = $qty;
                        $dp->rate = $price;
                        $dp->total_price = $total;
                        $dp->pricing_type = $p['pricing_type'] ?? 'CUSTOM';
                        $dp->uom = $p['uom'] ?? 'MT';
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'description')) $dp->description = $p['description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'add_description')) $dp->add_description = $p['add_description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'quality')) $dp->quality = $p['quality'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'packing')) $dp->packing = $p['packing'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'price_description')) $dp->price_description = $p['price_description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'premium')) $dp->premium = $premium;
                        $dp->version = 0;
                        $dp->active = true;
                        $dp->save();

                        DB::table('deal_products')->insert([
                            'deal_id' => $deal->id,
                            'products_id' => $dp->id
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error saving deal in store: ' . $e->getMessage());
        }

        // Log action
        try {
            DB::table('logs')->insert([
                'module' => 'OFFER',
                'data_id' => $offer->id,
                'date_time' => now(),
                'user_id' => Auth::id() ?? 1,
                'action' => 'CREATED',
                'history' => json_encode(['action' => 'Offer created']),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('offers.index')->with('success', 'Offer data have been saved');
    }

    public function update(Request $request, $id)
    {
        $offer = Offer::findOrFail($id);

        $request->validate([
            'type' => 'required|string',
            'offer_date' => 'required|string',
            'subject' => 'required|string|max:255',
            'delivery_plan' => 'required|string',
            'weights' => 'required|string',
            'payment_description' => 'required|string',
            'terms' => 'required|string',
            'meta_company_id' => 'required|exists:companies,id',
            'contact_id' => 'required|exists:contacts,id',
            'address_id' => 'required',
            'contact_representative_id' => 'required',
            'currency_id' => 'required|exists:currency,id',
            'incoterms' => 'required|string',
        ], [
            'type.required' => 'You must enter a type of contract',
            'offer_date.required' => 'You must enter a date',
            'subject.required' => 'You must enter a subject',
            'delivery_plan.required' => 'You must enter a delivery plan',
            'weights.required' => 'You must enter weights',
            'payment_description.required' => 'You must enter a payment description',
            'terms.required' => 'You must enter terms',
            'meta_company_id.required' => 'You must select a Meta Company',
            'contact_id.required' => 'You must select a contact name',
            'address_id.required' => 'You must select a contact address',
            'contact_representative_id.required' => 'You must select a contact person',
            'currency_id.required' => 'You must select a currency',
            'incoterms.required' => 'You must enter incoterms',
        ]);

        // 1. Only fields that belong to the `offer` table
        $offerFields = [
            'type', 'subject', 'description', 'internal_notes',
            'delivery_plan', 'quotational_period', 'weights',
            'payment_description', 'terms', 'extra_information',
            'payment_terms',
        ];
        $offerData = $request->only($offerFields);

        if ($request->filled('offer_date')) {
            $offerData['due_date'] = date('Y-m-d H:i:s', strtotime(str_replace('/', '-', $request->input('offer_date'))));
        }

        $offer->update($offerData);

        // 2. Deal fields belong to the `deal` table
        try {
            $dealId = strtoupper($offer->type ?? '') === 'BUY' ? $offer->purchase_id : $offer->sale_id;
            $deal = $dealId ? Deal::find($dealId) : null;
            if (!$deal) {
                $deal = new Deal();
                $deal->dollar_convertion_rate = 1.0;
            }

            $deal->meta_company_id = $request->input('meta_company_id');
            $deal->contact_id = $request->input('contact_id');
            $deal->address_id = $request->input('address_id');
            $deal->contact_representative_id = $request->input('contact_representative_id');
            $deal->currency_id = $request->input('currency_id');
            $deal->incoterms = $request->input('incoterms');
            $deal->payment_type_id = $request->input('payment_type_id');
            $deal->payment_terms_type_id = $request->input('payment_terms_type_id');
            $deal->payment_terms = $request->input('payment_terms');
            if ($request->filled('agree_date')) {
                $deal->payment_date = date('Y-m-d H:i:s', strtotime(str_replace('/', '-', $request->input('agree_date'))));
            } else {
                $deal->payment_date = null;
            }
            $deal->offer_id = $offer->id;
            $deal->save();

            // Link deal to offer if not already set or changed
            $needSave = false;
            if (strtoupper($offer->type ?? '') === 'BUY') {
                if ($offer->purchase_id != $deal->id) {
                    $offer->purchase_id = $deal->id;
                    $needSave = true;
                }
            } else {
                if ($offer->sale_id != $deal->id) {
                    $offer->sale_id = $deal->id;
                    $needSave = true;
                }
            }
            if ($needSave) {
                $offer->save();
            }

            // Deal products
            if ($request->has('products_json')) {
                $rawJson = $request->input('products_json');
                $productsList = is_string($rawJson) ? json_decode($rawJson, true) : $rawJson;
                if (is_array($productsList)) {
                    // Delete existing deal products for this deal
                    try {
                        $oldDpIds = DB::table('deal_products')->where('deal_id', $deal->id)->pluck('products_id');
                        if ($oldDpIds->isNotEmpty()) {
                            DB::table('deal_products')->where('deal_id', $deal->id)->delete();
                            DealProduct::whereIn('id', $oldDpIds)->delete();
                        }
                    } catch (\Throwable $e) {}

                    foreach ($productsList as $p) {
                        $qty = (float)($p['quantity'] ?? 0);
                        $price = (float)($p['unit_price'] ?? 0);
                        $premium = (float)($p['premium'] ?? 0);
                        $total = (float)($p['total'] ?? ($qty * ($price + $premium)));

                        $dp = new DealProduct();
                        $dp->product_id = !empty($p['product_id']) ? $p['product_id'] : null;
                        $dp->quantity = $qty;
                        $dp->rate = $price;
                        $dp->total_price = $total;
                        $dp->pricing_type = $p['pricing_type'] ?? 'CUSTOM';
                        $dp->uom = $p['uom'] ?? 'MT';
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'description')) $dp->description = $p['description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'add_description')) $dp->add_description = $p['add_description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'quality')) $dp->quality = $p['quality'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'packing')) $dp->packing = $p['packing'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'price_description')) $dp->price_description = $p['price_description'] ?? null;
                        if (\Illuminate\Support\Facades\Schema::hasColumn('deal_product', 'premium')) $dp->premium = $premium;
                        $dp->version = 0;
                        $dp->active = true;
                        $dp->save();

                        DB::table('deal_products')->insert([
                            'deal_id' => $deal->id,
                            'products_id' => $dp->id
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error saving deal in WebOfferController update: ' . $e->getMessage());
        }

        // Log action
        try {
            DB::table('logs')->insert([
                'module' => 'OFFER',
                'data_id' => $offer->id,
                'date_time' => now(),
                'user_id' => Auth::id() ?? 1,
                'action' => 'UPDATED',
                'history' => json_encode(['action' => 'Offer details updated']),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('offers.index')->with('success', 'Offer data have been saved');
    }

    public function destroy($id)
    {
        $this->deleteOffersByIds([(int) $id]);
        return redirect()->route('offers.index')->with('success', 'Offer data have been removed');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (!empty($ids)) {
            $this->deleteOffersByIds($ids);
        }
        return redirect()->route('offers.index')->with('success', 'Selected offers have been removed');
    }

    private function deleteOffersByIds(array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        DB::transaction(function () use ($ids) {
            foreach (['comments', 'generatedfiles', 'offer_member_ids', 'offer_tags', 'uploadedfiles'] as $tbl) {
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                        DB::table($tbl)->whereIn('offer_id', $ids)->delete();
                    }
                } catch (\Throwable $e) {}
            }

            try {
                DB::table('logs')->where('module', 'OFFER')->whereIn('data_id', $ids)->delete();
            } catch (\Throwable $e) {}

            $dealIds = Offer::whereIn('id', $ids)->get()->flatMap(fn ($o) => array_filter([$o->purchase_id, $o->sale_id]))->unique()->values()->all();
            Offer::whereIn('id', $ids)->update(['purchase_id' => null, 'sale_id' => null]);

            if (!empty($dealIds)) {
                try {
                    $dpIds = DB::table('deal_products')->whereIn('deal_id', $dealIds)->pluck('products_id')->all();
                    DB::table('deal_products')->whereIn('deal_id', $dealIds)->delete();
                    if (!empty($dpIds)) {
                        DealProduct::whereIn('id', $dpIds)->delete();
                    }
                    Deal::whereIn('id', $dealIds)->delete();
                } catch (\Throwable $e) {}
            }

            Offer::whereIn('id', $ids)->delete();
        });
    }

    public function updateStatus(Request $request, $id)
    {
        $offer = Offer::findOrFail($id);
        $status = strtoupper((string) $request->input('status', 'OPEN'));
        if (!in_array($status, ['OPEN', 'ACCEPTED', 'CANCELLED'], true)) {
            $status = 'OPEN';
        }
        $offer->status = $status;
        if ($status === 'CANCELLED') {
            $offer->cancellation_date = now();
            $offer->cancellation_reason = $request->input('reason');
        } elseif ($status === 'ACCEPTED') {
            $offer->close_date = now();
        }
        $offer->save();

        if ($status === 'CANCELLED') {
            return redirect()->route('offers.index')->with('success', "Offer marked as {$status}");
        }

        return redirect()->route('offers.show', $offer->id)->with('success', "Offer marked as {$status}");
    }

    public function convertToContract($id)
    {
        $offer = Offer::findOrFail($id);
        $offer->status = 'ACCEPTED';
        $offer->close_date = now();
        $offer->save();

        return redirect()->route('contracts.board')->with('success', "Offer " . ($offer->order_code ?? $offer->id) . " accepted!");
    }
}
