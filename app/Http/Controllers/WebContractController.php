<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ModelWorkflow;
use App\Models\Stage;
use App\Models\Deal;
use App\Models\DealProduct;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Currency;
use App\Models\PackType;
use App\Models\PaymentType;
use App\Models\PaymentTermsType;
use App\Models\Comment;
use App\Models\Checklist;
use App\Models\Checkitem;
use App\Models\Template;
use App\Models\Log;
use App\Models\GeneratedFile;
use App\Models\Country;
use App\Models\User;
use App\Models\DetachedNote;
use App\Models\DetachedNoteDetail;
use App\Services\OrderCodeService;
use App\Services\ContractActionService;
use App\Services\ContractAssociationService;
use App\Services\DocumentTemplateService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WebContractController extends Controller
{
    protected OrderCodeService $orderCodeService;
    protected ContractActionService $actionService;
    protected ContractAssociationService $associationService;
    protected DocumentTemplateService $docService;
    protected AuditLogService $auditService;

    public function __construct(
        OrderCodeService $orderCodeService,
        ContractActionService $actionService,
        ContractAssociationService $associationService,
        DocumentTemplateService $docService,
        AuditLogService $auditService
    ) {
        $this->orderCodeService = $orderCodeService;
        $this->actionService = $actionService;
        $this->associationService = $associationService;
        $this->docService = $docService;
        $this->auditService = $auditService;
    }

    public function board(Request $request, $modelId = null)
    {
        $models = ModelWorkflow::where('active', true)->get();
        $currentModel = $modelId ? ModelWorkflow::find($modelId) : $models->first();

        if (!$currentModel && $models->isNotEmpty()) {
            $currentModel = $models->first();
        }

        $stages = $currentModel ? $currentModel->stages()->orderBy('position')->get() : collect();

        $contracts = Contract::with([
            'stage',
            'purchase.metaCompany', 'purchase.contact', 'purchase.products.product',
            'sale.metaCompany', 'sale.contact', 'sale.products.product', 'sale.products.associatedContract',
            'checklists.checkitems', 'comments'
        ])
        ->where('status', 'OPEN')
        ->orderBy('id', 'desc')
        ->get();

        // Match Java ModelService.buildModelJson & React boardSlice company permission scoping
        $authUser = Auth::user();
        if ($authUser && !$authUser->isSuperAdmin()) {
            $userCompanies = $authUser->getAccessibleCompanies('CONTRACT');
            $contracts = $contracts->filter(function ($c) use ($userCompanies) {
                if ($c->purchase && $c->purchase->meta_company_id && !in_array((int)$c->purchase->meta_company_id, $userCompanies, true)) {
                    return false;
                }
                if ($c->sale && $c->sale->meta_company_id && !in_array((int)$c->sale->meta_company_id, $userCompanies, true)) {
                    return false;
                }
                return true;
            })->values();
        }

        $companies = Company::with('bankAccounts')->where('active', true)->get();
        $contacts = Contact::with(['addresses.representatives'])->where('active', true)->get();
        $products = Product::where('active', true)->get();
        $currencies = Currency::all();
        $packTypes = PackType::all();
        $paymentTypes = PaymentType::all();
        $paymentTerms = PaymentTermsType::all();
        $countries = Country::all();
        $users = User::all();

        return view('contracts.board', compact(
            'models', 'currentModel', 'stages', 'contracts',
            'companies', 'contacts', 'products', 'currencies',
            'packTypes', 'paymentTypes', 'paymentTerms', 'countries', 'users'
        ));
    }

    public function cardModal($id)
    {
        $contract = Contract::with([
            'stage',
            'purchase.metaCompany.bankAccounts',
            'purchase.contact.addresses.representatives',
            'purchase.address',
            'purchase.contactRepresentative',
            'purchase.shippingAddress',
            'purchase.countryOfOrigin',
            'purchase.currency',
            'purchase.paymentType',
            'purchase.paymentTermsType',
            'purchase.paymentAccount',
            'purchase.products.product',
            'sale.metaCompany.bankAccounts',
            'sale.contact.addresses.representatives',
            'sale.address',
            'sale.contactRepresentative',
            'sale.shippingAddress',
            'sale.countryOfOrigin',
            'sale.currency',
            'sale.paymentType',
            'sale.paymentTermsType',
            'sale.paymentAccount',
            'sale.products.product',
            'packingLists.packs.packType',
            'generatedFiles.template',
            'uploadedFiles',
            'checklists.checkitems',
            'comments.user'
        ])->findOrFail($id);

        // Ensure stage documents exist
        $this->docService->ensureDefaultDocumentsForContract($contract);
        $contract->load('generatedFiles.template');

        $stages = Stage::where('model_id', $contract->stage?->model_id ?? 1)->orderBy('position')->get();
        $templates = Template::all();
        $companies = Company::with('bankAccounts')->where('active', true)->get();
        $contacts = Contact::with(['addresses.representatives'])->where('active', true)->get();
        $products = Product::where('active', true)->get();
        $currencies = Currency::all();
        $packTypes = PackType::all();
        $paymentTypes = PaymentType::all();
        $paymentTerms = PaymentTermsType::all();
        $countries = Country::all();
        $users = User::all();

        $activities = Log::with('user')
            ->where('module', 'CONTRACT')
            ->where('data_id', $contract->id)
            ->orderBy('date_time', 'desc')
            ->get();

        $invoiceDiff = $this->docService->getInvoiceDifference($contract);

        $contract->loadMissing(['sale.products.associatedContract.purchase.contact', 'sale.products.associatedContract.purchase.metaCompany']);
        $associationCandidatesByProduct = [];
        if ($contract->type === 'SELL' && $contract->sale && $contract->sale->products) {
            foreach ($contract->sale->products as $dp) {
                if ($dp->product_id && !isset($associationCandidatesByProduct[$dp->product_id])) {
                    $associationCandidatesByProduct[$dp->product_id] = $this->getAssociationCandidatesForProduct((int) $dp->product_id);
                }
                if ($dp->product_id && $dp->associated_contract_id && $dp->associatedContract) {
                    $existingIds = array_column($associationCandidatesByProduct[$dp->product_id], 'id');
                    if (!in_array((int) $dp->associated_contract_id, array_map('intval', $existingIds), true)) {
                        $ac = $dp->associatedContract;
                        array_unshift($associationCandidatesByProduct[$dp->product_id], [
                            'id' => $ac->id,
                            'orderCode' => $ac->order_code ?? $ac->orderCode,
                            'purchaseName' => $ac->purchase?->contact?->name ?? '',
                            'metaCompanyName' => $ac->purchase?->metaCompany?->name ?? '',
                            'status' => $ac->status ?? 'CLOSED',
                        ]);
                    }
                }
            }
        }

        return view('contracts.partials.card-modal', compact(
            'contract', 'stages', 'templates', 'companies', 'contacts', 
            'products', 'currencies', 'packTypes', 'paymentTypes', 'paymentTerms', 
            'countries', 'activities', 'users', 'invoiceDiff', 'associationCandidatesByProduct'
        ));
    }

    private function getAssociationCandidatesForProduct(int $productId): array
    {
        $contracts = Contract::with(['purchase.contact', 'purchase.metaCompany', 'purchase.products'])
            ->where('type', 'BUY')
            ->where('status', 'OPEN')
            ->where('active', true)
            ->whereNotNull('order_code')
            ->whereHas('stage', function ($q) {
                $q->where('type', '!=', 'DRAFT');
            })
            ->whereHas('purchase.products', function ($q) use ($productId) {
                $q->where('product_id', $productId);
            })
            ->orderByDesc('id')
            ->get();

        return $contracts->map(function ($c) {
            return [
                'id' => $c->id,
                'orderCode' => $c->order_code ?? $c->orderCode,
                'purchaseName' => $c->purchase?->contact?->name ?? '',
                'metaCompanyName' => $c->purchase?->metaCompany?->name ?? '',
                'status' => $c->status ?? 'OPEN',
            ];
        })->values()->all();
    }

    public function contractsForAssociation($productId)
    {
        return response()->json($this->getAssociationCandidatesForProduct((int) $productId));
    }

    public function pendingPriorityContracts($contractId, $productId)
    {
        $cId = (int) $contractId;
        $pId = (int) $productId;

        $query = Contract::where('status', 'OPEN')
            ->where('type', 'SELL')
            ->where('id', '!=', $cId)
            ->whereHas('sale.products', function ($q) use ($pId) {
                $q->where('product_id', $pId)
                  ->whereNull('associated_contract_id');
            });

        if ($cId > 0) {
            $query->where('id', '<', $cId);
        }

        $orderCodes = $query->pluck('order_code')->filter()->values();

        return response()->json($orderCodes);
    }

    public function update(Request $request, $id)
    {
        try {
            $contract = DB::transaction(function () use ($request, $id) {
                $contract = Contract::with(['purchase.products', 'sale.products'])->findOrFail($id);

                if ($request->has('dueDate') || $request->has('due_date')) {
                    $rawDate = $request->input('dueDate') ?: $request->input('due_date');
                    $contract->due_date = Contract::normalizeDateValue($rawDate) ?: $contract->due_date;
                }
                if ($request->has('type')) {
                    $contract->type = $request->input('type');
                }
                if ($request->has('description')) {
                    $contract->description = $request->input('description');
                }
                if ($request->has('weight_tolerance') || $request->has('weightTolerance')) {
                    $wt = $request->input('weight_tolerance') ?? $request->input('weightTolerance');
                    $contract->weight_tolerance = $wt !== '' && $wt !== null ? (float) $wt : null;
                }
                if ($request->has('mode_of_transport') || $request->has('modeOfTransport')) {
                    $contract->mode_of_transport = $request->input('mode_of_transport') ?? $request->input('modeOfTransport');
                }
                if ($request->has('port_of_loading') || $request->has('portOfLoading')) {
                    $contract->port_of_loading = $request->input('port_of_loading') ?? $request->input('portOfLoading');
                }
                if ($request->has('port_of_delivery') || $request->has('portOfDelivery')) {
                    $contract->port_of_delivery = $request->input('port_of_delivery') ?? $request->input('portOfDelivery');
                }
                if ($request->has('loading_date') || $request->has('loadingDate')) {
                    $rawLoad = $request->input('loading_date') ?: $request->input('loadingDate');
                    $contract->loading_date = Contract::normalizeDateValue($rawLoad);
                }
                if ($request->has('transport_price_agreed') || $request->has('transportPriceAgreed') || $request->has('priceAgreed')) {
                    $pa = $request->input('transport_price_agreed') ?? ($request->input('transportPriceAgreed') ?? $request->input('priceAgreed'));
                    $contract->transport_price_agreed = $pa !== '' && $pa !== null ? (float) $pa : null;
                }
                if ($request->has('transport_notes') || $request->has('transportNotes')) {
                    $contract->transport_notes = $request->input('transport_notes') ?? $request->input('transportNotes');
                }
                if ($request->has('transport_special_notes') || $request->has('transportSpecialNotes') || $request->has('special_notes') || $request->has('specialNotes')) {
                    $contract->transport_special_notes = $request->input('transport_special_notes') ?? ($request->input('transportSpecialNotes') ?? ($request->input('special_notes') ?? $request->input('specialNotes')));
                }

                // Update Buying Deal (Purchase) if BUY or BUY_AND_SELL
                if (in_array($contract->type, ['BUY', 'BUY_AND_SELL'])) {
                    $buyingInput = $request->input('buying');
                    if (is_array($buyingInput)) {
                        $purchaseDeal = $this->applyDealInputToDeal($contract->purchase, $buyingInput);
                        if (!$contract->purchase_id) {
                            $contract->purchase_id = $purchaseDeal->id;
                            $contract->setRelation('purchase', $purchaseDeal);
                        }
                    } elseif ($contract->purchase) {
                        $this->applyFlatDealInput($contract->purchase, $request);
                    }

                    if ($request->has('buying_products_json') && $contract->purchase) {
                        $buyingProducts = json_decode($request->input('buying_products_json', '[]'), true);
                        if (is_array($buyingProducts)) {
                            $this->syncModalDealProducts($contract->purchase, $buyingProducts, $contract, false);
                        }
                    }
                }

                // Update Selling Deal (Sale) if SELL or BUY_AND_SELL
                if (in_array($contract->type, ['SELL', 'BUY_AND_SELL'])) {
                    $sellingInput = $request->input('selling');
                    if (is_array($sellingInput)) {
                        $saleDeal = $this->applyDealInputToDeal($contract->sale, $sellingInput);
                        if (!$contract->sale_id) {
                            $contract->sale_id = $saleDeal->id;
                            $contract->setRelation('sale', $saleDeal);
                        }
                    } elseif ($contract->sale && !$request->has('buying')) {
                        $this->applyFlatDealInput($contract->sale, $request);
                    }

                    if ($request->has('selling_products_json') && $contract->sale) {
                        $sellingProducts = json_decode($request->input('selling_products_json', '[]'), true);
                        if (is_array($sellingProducts)) {
                            $this->syncModalDealProducts($contract->sale, $sellingProducts, $contract, true);
                        }
                    }
                }

                $contract->save();

                // Sync Labels, Members, and Checklists when submitted from Card Modal
                if ($request->boolean('from_card_modal')) {
                    if (Schema::hasTable('contract_tags') && Schema::hasColumn('contract_tags', 'contract_id')) {
                        $labels = $request->input('labels', []);
                        DB::table('contract_tags')->where('contract_id', $contract->id)->delete();
                        if (is_array($labels)) {
                            foreach (array_unique(array_filter($labels)) as $tag) {
                                DB::table('contract_tags')->insert([
                                    'contract_id' => $contract->id,
                                    'tags' => (string) $tag,
                                ]);
                            }
                        }
                    }

                    if (Schema::hasTable('contract_member_ids') && Schema::hasColumn('contract_member_ids', 'contract_id')) {
                        $memberIds = $request->input('member_ids', []);
                        DB::table('contract_member_ids')->where('contract_id', $contract->id)->delete();
                        if (is_array($memberIds)) {
                            foreach (array_unique(array_filter($memberIds)) as $mId) {
                                DB::table('contract_member_ids')->insert([
                                    'contract_id' => $contract->id,
                                    'member_ids' => (int) $mId,
                                ]);
                            }
                        }
                    }

                    if ($request->has('checklists_json') && Schema::hasTable('checklists') && Schema::hasTable('checkitems')) {
                        $checklistsData = json_decode($request->input('checklists_json', '[]'), true);
                        if (is_array($checklistsData)) {
                            $this->syncModalChecklists($contract, $checklistsData);
                        }
                    }
                }

                $this->auditService->register('CONTRACT', $contract->id, 'UPDATED', json_encode($request->all()));

                return $contract;
            });

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Contract updated successfully',
                    'contract' => $contract
                ]);
            }

            return back()->with('success', 'Contract updated successfully');
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    private function applyDealInputToDeal(?Deal $deal, array $input): Deal
    {
        if (!$deal) {
            $deal = new Deal();
        }
        $scalarKeys = [
            'meta_company_id', 'payment_account_id', 'country_of_origin_id',
            'contact_id', 'address_id', 'contact_representative_id',
            'shipping_address_id', 'currency_id', 'incoterms',
            'external_order_number', 'payment_type_id', 'payment_terms_type_id',
            'payment_terms', 'notes'
        ];
        foreach ($scalarKeys as $k) {
            if (array_key_exists($k, $input)) {
                $val = $input[$k];
                $deal->{$k} = ($val === '' || $val === null) ? null : $val;
            }
        }
        if (array_key_exists('dollar_convertion_rate', $input)) {
            $val = $input['dollar_convertion_rate'];
            $deal->dollar_convertion_rate = ($val === '' || $val === null) ? null : (float) $val;
        }
        if (array_key_exists('advanced_payment', $input)) {
            $val = $input['advanced_payment'];
            $deal->advanced_payment = ($val === '' || $val === null) ? null : (float) $val;
        }
        if (array_key_exists('payment_date', $input)) {
            $val = $input['payment_date'];
            $deal->payment_date = !empty($val) ? Contract::normalizeDateValue($val) : null;
        }
        $deal->save();
        return $deal;
    }

    private function applyFlatDealInput(Deal $deal, Request $request): void
    {
        $dealFields = [];
        if ($request->filled('meta_company_id')) $dealFields['meta_company_id'] = $request->input('meta_company_id');
        if ($request->filled('payment_account_id')) $dealFields['payment_account_id'] = $request->input('payment_account_id');
        if ($request->has('payment_date')) $dealFields['payment_date'] = $request->filled('payment_date') ? Contract::normalizeDateValue($request->input('payment_date')) : null;
        if ($request->filled('country_of_origin_id')) $dealFields['country_of_origin_id'] = $request->input('country_of_origin_id');
        if ($request->filled('contact_id')) $dealFields['contact_id'] = $request->input('contact_id');
        if ($request->filled('address_id')) $dealFields['address_id'] = $request->input('address_id');
        if ($request->filled('contact_representative_id')) $dealFields['contact_representative_id'] = $request->input('contact_representative_id');
        if ($request->filled('shipping_address_id')) $dealFields['shipping_address_id'] = $request->input('shipping_address_id');
        if ($request->filled('currency_id')) $dealFields['currency_id'] = $request->input('currency_id');
        if ($request->has('dollar_convertion_rate')) $dealFields['dollar_convertion_rate'] = $request->filled('dollar_convertion_rate') ? (float)$request->input('dollar_convertion_rate') : null;
        if ($request->has('incoterms')) $dealFields['incoterms'] = $request->input('incoterms');
        if ($request->has('external_order_number')) $dealFields['external_order_number'] = $request->input('external_order_number');
        if ($request->filled('payment_type_id')) $dealFields['payment_type_id'] = $request->input('payment_type_id');
        if ($request->filled('payment_terms_type_id')) $dealFields['payment_terms_type_id'] = $request->input('payment_terms_type_id');
        if ($request->has('payment_terms')) $dealFields['payment_terms'] = $request->input('payment_terms');
        if ($request->has('advanced_payment')) $dealFields['advanced_payment'] = $request->filled('advanced_payment') ? (float)$request->input('advanced_payment') : null;
        if ($request->has('notes')) $dealFields['notes'] = $request->input('notes');

        if (!empty($dealFields)) {
            $deal->update($dealFields);
        }
    }

    private function syncModalDealProducts(Deal $deal, array $items, Contract $contract, bool $isSale): void
    {
        $isRequiredDeal = ($contract->type === 'BUY' && !$isSale)
            || ($contract->type === 'SELL' && $isSale)
            || ($contract->type === 'BUY_AND_SELL' && !$isSale);

        if ($isRequiredDeal && count($items) === 0) {
            throw new \RuntimeException('Contract must have at least one Product.');
        }

        $existingMap = $deal->products()->get()->keyBy('id');
        $incomingIds = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId <= 0) {
                throw new \RuntimeException('Each product row must have a valid Product selected.');
            }

            $existingId = !empty($item['id']) && $existingMap->has((int) $item['id']) ? (int) $item['id'] : null;
            $dp = $existingId ? $existingMap->get($existingId) : new DealProduct();

            $qty = (float) ($item['quantity'] ?? 0);
            $pricingType = strtoupper(trim((string) ($item['pricing_type'] ?? 'CUSTOM'))) === 'LME' ? 'LME' : 'CUSTOM';
            $lmePrice = ($pricingType === 'LME' && isset($item['lme_price']) && $item['lme_price'] !== '' && $item['lme_price'] !== null)
                ? (float) $item['lme_price'] : null;
            $lmePct = ($pricingType === 'LME' && isset($item['lme_price_percentage']) && $item['lme_price_percentage'] !== '' && $item['lme_price_percentage'] !== null)
                ? (float) $item['lme_price_percentage'] : null;
            $rate = (isset($item['rate']) && $item['rate'] !== '' && $item['rate'] !== null)
                ? (float) $item['rate']
                : (($pricingType === 'LME' && $lmePrice !== null && $lmePct !== null) ? (($lmePrice * $lmePct) / 100.0) : 0.0);
            $premium = isset($item['premium']) && $item['premium'] !== '' && $item['premium'] !== null ? (float) $item['premium'] : 0.0;
            $totalPrice = round($qty * ($rate + $premium), 2);

            $assocContractId = null;
            $contractOrderCode = null;
            if ($isSale && $contract->type === 'SELL' && !empty($item['associated_contract_id'])) {
                $assocId = (int) $item['associated_contract_id'];
                $isSameExistingAssociation = ($existingId !== null && (int) $dp->associated_contract_id === $assocId);
                $assocContract = Contract::with(['purchase.products'])->find($assocId);
                if (!$assocContract) {
                    throw new \RuntimeException("Associated purchase contract #{$assocId} was not found.");
                }
                if (!$isSameExistingAssociation && $assocContract->status !== 'OPEN') {
                    throw new \RuntimeException("Contract {$assocContract->order_code} is not OPEN and cannot be associated.");
                }
                if (!$isSameExistingAssociation || $qty > ((float) $dp->quantity + 0.0001)) {
                    $purchaseTotalQty = $assocContract->purchase?->products
                        ? $assocContract->purchase->products->where('product_id', $productId)->sum('quantity')
                        : 0;
                    if ($purchaseTotalQty <= 0) {
                        throw new \RuntimeException("Cannot associate: Contract {$assocContract->order_code} does not have the selected product.");
                    }
                    $reservedQty = (float) DB::table('deal_product as dp')
                        ->join('deal_products as dps', 'dp.id', '=', 'dps.products_id')
                        ->join('deal as dl', 'dl.id', '=', 'dps.deal_id')
                        ->join('contracts as c', 'c.sale_id', '=', 'dl.id')
                        ->where('c.status', '<>', 'CANCELLED')
                        ->where('dp.associated_contract_id', $assocId)
                        ->where('dp.product_id', $productId)
                        ->when($existingId, fn($q) => $q->where('dp.id', '<>', $existingId))
                        ->sum('dp.quantity');

                    if (($reservedQty + $qty) - $purchaseTotalQty > 0.0001) {
                        throw new \RuntimeException("Cannot associate: Contract {$assocContract->order_code} does not have enough remaining product balance.");
                    }
                }

                $assocContractId = $assocContract->id;
                $contractOrderCode = $assocContract->order_code;
            }

            $productModel = Product::find($productId);

            $dp->product_id = $productId;
            $dp->status = strtoupper((string) ($item['status'] ?? 'STORED')) === 'IN_PROGRESS' ? 'IN_PROGRESS' : 'STORED';
            $dp->description = $item['description'] ?? null;
            $dp->add_description = $item['add_description'] ?? null;
            $dp->quality = !$isSale ? ($item['quality'] ?? null) : $dp->quality;
            $dp->packing = !$isSale ? ($item['packing'] ?? null) : $dp->packing;
            $dp->quantity = $qty;
            $dp->uom = !empty($item['uom']) ? $item['uom'] : ($productModel?->uom ?? 'MT');
            $dp->net_weight = isset($item['net_weight']) && $item['net_weight'] !== '' && $item['net_weight'] !== null ? (float) $item['net_weight'] : null;
            $dp->gross_weight = isset($item['gross_weight']) && $item['gross_weight'] !== '' && $item['gross_weight'] !== null ? (float) $item['gross_weight'] : null;
            $dp->price_description = $item['price_description'] ?? null;
            $dp->quantity_collected = !$isSale && isset($item['quantity_collected']) && $item['quantity_collected'] !== '' && $item['quantity_collected'] !== null ? (float) $item['quantity_collected'] : $dp->quantity_collected;
            $dp->quantity_shipped = $isSale && isset($item['quantity_shipped']) && $item['quantity_shipped'] !== '' && $item['quantity_shipped'] !== null ? (float) $item['quantity_shipped'] : $dp->quantity_shipped;
            $dp->quantity_received = $isSale && isset($item['quantity_received']) && $item['quantity_received'] !== '' && $item['quantity_received'] !== null ? (float) $item['quantity_received'] : $dp->quantity_received;
            $dp->pricing_type = $pricingType;
            if (!empty($item['start_date'])) {
                $existingStartYmd = $dp->start_date ? \Carbon\Carbon::parse($dp->start_date)->format('Y-m-d') : null;
                if ($existingStartYmd !== trim((string) $item['start_date'])) {
                    $dp->start_date = Contract::normalizeDateValue($item['start_date']);
                }
            } elseif (!$dp->start_date) {
                $dp->start_date = now();
            }
            if (!empty($item['end_date'])) {
                $existingEndYmd = $dp->end_date ? \Carbon\Carbon::parse($dp->end_date)->format('Y-m-d') : null;
                if ($existingEndYmd !== trim((string) $item['end_date'])) {
                    $dp->end_date = Contract::normalizeDateValue($item['end_date']);
                }
            } elseif (!$dp->end_date) {
                $dp->end_date = now();
            }
            $dp->lme_price = $lmePrice;
            $dp->lme_price_percentage = $lmePct;
            $dp->rate = $rate;
            $dp->premium = $premium;
            $dp->total_price = $totalPrice;
            $dp->associated_contract_id = $assocContractId;
            $dp->contract_order_code = $contractOrderCode;
            $dp->active = true;
            $dp->version = ($dp->version ?? 0) + ($existingId ? 1 : 0);
            $dp->save();

            if (!$existingId) {
                $deal->products()->attach($dp->id);
            }
            $incomingIds[] = $dp->id;
        }

        // Handle deleted products
        $removedIds = $existingMap->keys()->diff($incomingIds);
        foreach ($removedIds as $remId) {
            $inPacks = Schema::hasTable('pack') && DB::table('pack')->where('deal_product_id', $remId)->exists();
            $inNotes = Schema::hasTable('detached_note_detail') && DB::table('detached_note_detail')->where('deal_product_id', $remId)->exists();
            if ($inPacks || $inNotes) {
                $remName = $existingMap->get($remId)?->product?->name ?? "Product #{$remId}";
                throw new \RuntimeException("Cannot delete '{$remName}' because it is referenced by a Packing List or Detached Note.");
            }
            if (Schema::hasTable('deal_products')) {
                DB::table('deal_products')->where('deal_id', $deal->id)->where('products_id', $remId)->delete();
            }
            DealProduct::where('id', $remId)->delete();
        }
    }

    private function syncModalChecklists(Contract $contract, array $checklistsData): void
    {
        $existingChecklists = Checklist::with('checkitems')->where('contract_id', $contract->id)->get()->keyBy('id');
        $incomingChecklistIds = [];

        foreach ($checklistsData as $chkData) {
            $chkId = !empty($chkData['id']) && $existingChecklists->has((int) $chkData['id']) ? (int) $chkData['id'] : null;
            $chk = $chkId ? $existingChecklists->get($chkId) : new Checklist();
            $chk->contract_id = $contract->id;
            $chk->name = $chkData['name'] ?? 'Checklist';
            $chk->active = true;
            $chk->version = ($chk->version ?? 0) + ($chkId ? 1 : 0);
            $chk->save();

            $incomingChecklistIds[] = $chk->id;

            $existingItems = Checkitem::where('checklist_id', $chk->id)->get()->keyBy('id');
            $incomingItemIds = [];
            foreach (($chkData['checkItems'] ?? []) as $ciData) {
                $ciId = !empty($ciData['id']) && $existingItems->has((int) $ciData['id']) ? (int) $ciData['id'] : null;
                $ci = $ciId ? $existingItems->get($ciId) : new Checkitem();
                $ci->checklist_id = $chk->id;
                $ci->name = $ciData['name'] ?? '';
                $ci->checked = !empty($ciData['checked']);
                $ci->active = true;
                $ci->version = ($ci->version ?? 0) + ($ciId ? 1 : 0);
                $ci->save();
                $incomingItemIds[] = $ci->id;
            }

            $removedItemIds = $existingItems->keys()->diff($incomingItemIds);
            if ($removedItemIds->isNotEmpty()) {
                Checkitem::whereIn('id', $removedItemIds)->delete();
            }
        }

        $removedChkIds = $existingChecklists->keys()->diff($incomingChecklistIds);
        if ($removedChkIds->isNotEmpty()) {
            Checkitem::whereIn('checklist_id', $removedChkIds)->delete();
            Checklist::whereIn('id', $removedChkIds)->delete();
        }
    }

    public function moveStage(Request $request, $contractId)
    {
        $stageId = (int) $request->input('stage_id');
        try {
            $this->actionService->move((int) $contractId, $stageId, Auth::id());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Contract moved successfully',
                    'contract_id' => $contractId,
                    'stage_id' => $stageId
                ]);
            }
            return back()->with('success', 'Contract moved successfully');
        } catch (\Throwable $e) {
            try {
                $contract = Contract::findOrFail($contractId);
                $contract->stage_id = $stageId;
                $contract->stage_contract_id = $stageId;
                $contract->save();
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Contract moved successfully',
                        'contract_id' => $contractId,
                        'stage_id' => $stageId
                    ]);
                }
                return back()->with('success', 'Contract moved successfully');
            } catch (\Throwable $fallbackEx) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                }
                return back()->with('error', $e->getMessage());
            }
        }
    }

    public function moveStageDirect(Request $request, $contractId, $stageId)
    {
        $request->merge(['stage_id' => $stageId]);
        return $this->moveStage($request, $contractId);
    }

    public function store(Request $request)
    {
        $rawType = $request->input('type', 'BUY_AND_SELL');
        if ($rawType === 'Purchase & Sales' || $rawType === 'BUY_AND_SELL') {
            $type = 'BUY_AND_SELL';
        } elseif ($rawType === 'Purchase' || $rawType === 'BUY') {
            $type = 'BUY';
        } else {
            $type = 'SELL';
        }

        $rules = [];
        $messages = [];
        if (in_array($type, ['BUY', 'BUY_AND_SELL'])) {
            $rules = array_merge($rules, [
                'buying_meta_company_id' => 'required_without:meta_company_id|nullable|exists:companies,id',
                'buying_country_of_origin_id' => 'required_without:country_id|nullable|exists:countries,id',
                'buying_contact_id' => 'required_without:contact_id|nullable|exists:contacts,id',
                'buying_currency_id' => 'required_without:currency_id|nullable|exists:currency,id',
                'buying_incoterms' => 'required_without:incoterms|nullable|string',
                'buying_payment_type_id' => 'required_without:payment_type_id|nullable|exists:payment_type,id',
                'buying_payment_terms_type_id' => 'required_without:payment_terms_type_id|nullable|exists:payment_terms_type,id',
                'buying_payment_terms' => 'required_without:payment_terms|nullable|string',
            ]);
            $messages = array_merge($messages, [
                'buying_meta_company_id.required_without' => 'Buying: Meta Company is required',
                'buying_country_of_origin_id.required_without' => 'Buying: Country of origin is required',
                'buying_contact_id.required_without' => 'Buying: Contact Name is required',
                'buying_currency_id.required_without' => 'Buying: Currency is required',
                'buying_incoterms.required_without' => 'Buying: Incoterms is required',
                'buying_payment_type_id.required_without' => 'Buying: Payment type is required',
                'buying_payment_terms_type_id.required_without' => 'Buying: Payment Terms type is required',
                'buying_payment_terms.required_without' => 'Buying: Payment Terms is required',
            ]);
        }
        if (in_array($type, ['SELL', 'BUY_AND_SELL'])) {
            $rules = array_merge($rules, [
                'selling_meta_company_id' => 'required_without:meta_company_id|nullable|exists:companies,id',
                'selling_country_of_origin_id' => 'required_without:country_id|nullable|exists:countries,id',
                'selling_contact_id' => 'required_without:contact_id|nullable|exists:contacts,id',
                'selling_currency_id' => 'required_without:currency_id|nullable|exists:currency,id',
                'selling_incoterms' => 'required_without:incoterms|nullable|string',
                'selling_payment_type_id' => 'required_without:payment_type_id|nullable|exists:payment_type,id',
                'selling_payment_terms_type_id' => 'required_without:payment_terms_type_id|nullable|exists:payment_terms_type,id',
                'selling_payment_terms' => 'required_without:payment_terms|nullable|string',
            ]);
            $messages = array_merge($messages, [
                'selling_meta_company_id.required_without' => 'Selling: Meta Company is required',
                'selling_country_of_origin_id.required_without' => 'Selling: Country of origin is required',
                'selling_contact_id.required_without' => 'Selling: Contact Name is required',
                'selling_currency_id.required_without' => 'Selling: Currency is required',
                'selling_incoterms.required_without' => 'Selling: Incoterms is required',
                'selling_payment_type_id.required_without' => 'Selling: Payment type is required',
                'selling_payment_terms_type_id.required_without' => 'Selling: Payment Terms type is required',
                'selling_payment_terms.required_without' => 'Selling: Payment Terms is required',
            ]);
        }
        if (!empty($rules)) {
            $request->validate($rules, $messages);
        }

        $firstStage = Stage::where('model_id', $request->input('model_id', 1))->orderBy('position')->first();

        // Parse due_date
        $dueDate = now();
        if ($request->filled('order_date')) {
            $dueDate = Contract::normalizeDateValue($request->input('order_date')) ?: now();
        } elseif ($request->filled('due_date')) {
            $dueDate = Contract::normalizeDateValue($request->input('due_date')) ?: now();
        }

        $purchaseDeal = null;
        $saleDeal = null;

        // 1. Process Buying from deal (Purchase) if BUY or BUY_AND_SELL
        if (in_array($type, ['BUY', 'BUY_AND_SELL'])) {
            $buyingCompanyId = $request->input('buying_meta_company_id') ?: $request->input('meta_company_id');
            $buyingContactId = $request->input('buying_contact_id') ?: $request->input('contact_id');

            $buyingAddressId = $request->input('buying_contact_address_id') ?: $request->input('contact_address_id');
            $buyingRepId = $request->input('buying_contact_person_id') ?: $request->input('contact_person_id');
            $buyingCollectionAddressId = $request->input('buying_collection_address_id') ?: $request->input('collection_address_id');
            $buyingBankAccountId = $request->input('buying_payment_bank_account_id') ?: $request->input('payment_bank_account_id');
            $buyingCurrencyId = $request->input('buying_currency_id') ?: $request->input('currency_id');
            $buyingCountryId = $request->input('buying_country_of_origin_id') ?: $request->input('country_id');

            $buyingPaymentDate = null;
            if ($request->filled('buying_payment_date') || $request->filled('payment_date')) {
                $pDate = $request->input('buying_payment_date') ?: $request->input('payment_date');
                $buyingPaymentDate = Contract::normalizeDateValue($pDate);
            }

            $purchaseDeal = Deal::create([
                'meta_company_id' => $buyingCompanyId,
                'contact_id' => $buyingContactId,
                'contact_representative_id' => $buyingRepId,
                'address_id' => $buyingAddressId,
                'shipping_address_id' => $buyingCollectionAddressId,
                'payment_account_id' => $buyingBankAccountId,
                'currency_id' => $buyingCurrencyId,
                'country_of_origin_id' => $buyingCountryId,
                'dollar_convertion_rate' => (float) ($request->input('buying_dollar_conversion') ?: $request->input('dollar_conversion') ?: 1.0),
                'incoterms' => $request->input('buying_incoterms') ?: $request->input('incoterms'),
                'external_order_number' => $request->input('buying_customer_order_number') ?: $request->input('customer_order_number'),
                'payment_type_id' => $request->input('buying_payment_type_id') ?: $request->input('payment_type_id'),
                'payment_terms_type_id' => $request->input('buying_payment_terms_type_id') ?: $request->input('payment_terms_type_id'),
                'payment_terms' => $request->input('buying_payment_terms') ?: $request->input('payment_terms'),
                'advanced_payment' => $request->input('buying_advanced_payment') ? (float) $request->input('buying_advanced_payment') : null,
                'notes' => $request->input('buying_notes') ?: $request->input('notes'),
                'payment_date' => $buyingPaymentDate,
                'payment_status' => $buyingPaymentDate ? 'PAID' : 'PENDING',
            ]);

            // Save buying products
            $buyingProducts = $request->input('buying_products');
            if (is_array($buyingProducts) && count($buyingProducts) > 0) {
                foreach ($buyingProducts as $pData) {
                    if (empty($pData['product_id'])) continue;
                    $qty = (float) ($pData['quantity'] ?? 0);
                    $rate = (float) ($pData['unit_price'] ?? 0);
                    $rawPricing = strtoupper(trim((string)($pData['pricing_type'] ?? 'CUSTOM')));
                    $pricingType = ($rawPricing === 'LME' || $rawPricing === 'FORMULA') ? 'LME' : 'CUSTOM';
                    $dealProduct = DealProduct::create([
                        'product_id' => $pData['product_id'],
                        'quantity' => $qty,
                        'rate' => $rate,
                        'uom' => $pData['uom'] ?? 'MT',
                        'total_price' => $qty * $rate,
                        'pricing_type' => $pricingType,
                        'status' => 'STORED',
                        'active' => true,
                    ]);
                    $purchaseDeal->products()->attach($dealProduct->id);
                }
            } else {
                $productId = $request->input('product_id');
                $quantity = (float) ($request->input('quantity') ?: 0);
                $unitPrice = (float) ($request->input('unit_price') ?: 0);
                if ($productId) {
                    $dealProduct = DealProduct::create([
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'rate' => $unitPrice,
                        'uom' => 'MT',
                        'total_price' => $quantity * $unitPrice,
                        'pricing_type' => 'CUSTOM',
                        'status' => 'STORED',
                        'active' => true,
                    ]);
                    $purchaseDeal->products()->attach($dealProduct->id);
                }
            }
        }

        // 2. Process Selling to deal (Sale) if SELL or BUY_AND_SELL
        if (in_array($type, ['SELL', 'BUY_AND_SELL'])) {
            $sellingCompanyId = $request->input('selling_meta_company_id') ?: $request->input('meta_company_id');
            $sellingContactId = $request->input('selling_contact_id') ?: $request->input('contact_id');

            $sellingAddressId = $request->input('selling_contact_address_id') ?: $request->input('contact_address_id');
            $sellingRepId = $request->input('selling_contact_person_id') ?: $request->input('contact_person_id');
            $sellingShippingAddressId = $request->input('selling_shipping_address_id') ?: $request->input('shipping_address_id');
            $sellingBankAccountId = $request->input('selling_payment_bank_account_id') ?: $request->input('payment_bank_account_id');
            $sellingCurrencyId = $request->input('selling_currency_id') ?: $request->input('currency_id');
            $sellingCountryId = $request->input('selling_country_of_origin_id') ?: $request->input('country_id');

            $sellingPaymentDate = null;
            if ($request->filled('selling_payment_date')) {
                $sellingPaymentDate = Contract::normalizeDateValue($request->input('selling_payment_date'));
            }

            $saleDeal = Deal::create([
                'meta_company_id' => $sellingCompanyId,
                'contact_id' => $sellingContactId,
                'contact_representative_id' => $sellingRepId,
                'address_id' => $sellingAddressId,
                'shipping_address_id' => $sellingShippingAddressId,
                'payment_account_id' => $sellingBankAccountId,
                'currency_id' => $sellingCurrencyId,
                'country_of_origin_id' => $sellingCountryId,
                'dollar_convertion_rate' => (float) ($request->input('selling_dollar_conversion') ?: 1.0),
                'incoterms' => $request->input('selling_incoterms'),
                'external_order_number' => $request->input('selling_customer_order_number'),
                'payment_type_id' => $request->input('selling_payment_type_id') ?: $request->input('payment_type_id'),
                'payment_terms_type_id' => $request->input('selling_payment_terms_type_id') ?: $request->input('payment_terms_type_id'),
                'payment_terms' => $request->input('selling_payment_terms'),
                'advanced_payment' => $request->input('selling_advanced_payment') ? (float) $request->input('selling_advanced_payment') : null,
                'notes' => $request->input('selling_notes'),
                'payment_date' => $sellingPaymentDate,
                'payment_status' => $sellingPaymentDate ? 'PAID' : 'PENDING',
            ]);

            // Save selling products
            $sellingProducts = $request->input('selling_products');
            if (is_array($sellingProducts) && count($sellingProducts) > 0) {
                foreach ($sellingProducts as $pData) {
                    if (empty($pData['product_id'])) continue;
                    $qty = (float) ($pData['quantity'] ?? 0);
                    $rate = (float) ($pData['unit_price'] ?? 0);
                    $rawPricing = strtoupper(trim((string)($pData['pricing_type'] ?? 'CUSTOM')));
                    $pricingType = ($rawPricing === 'LME' || $rawPricing === 'FORMULA') ? 'LME' : 'CUSTOM';
                    $dealProduct = DealProduct::create([
                        'product_id' => $pData['product_id'],
                        'quantity' => $qty,
                        'rate' => $rate,
                        'uom' => $pData['uom'] ?? 'MT',
                        'total_price' => $qty * $rate,
                        'pricing_type' => $pricingType,
                        'status' => 'STORED',
                        'active' => true,
                    ]);
                    $saleDeal->products()->attach($dealProduct->id);
                }
            } elseif ($type === 'SELL') {
                $productId = $request->input('product_id');
                $quantity = (float) ($request->input('quantity') ?: 0);
                $unitPrice = (float) ($request->input('unit_price') ?: 0);
                if ($productId) {
                    $dealProduct = DealProduct::create([
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'rate' => $unitPrice,
                        'uom' => 'MT',
                        'total_price' => $quantity * $unitPrice,
                        'pricing_type' => 'CUSTOM',
                        'status' => 'STORED',
                        'active' => true,
                    ]);
                    $saleDeal->products()->attach($dealProduct->id);
                }
            }
        }

        // 3. Create Contract
        $contract = Contract::create([
            'due_date' => $dueDate,
            'type' => $type,
            'stage_id' => $firstStage?->id ?? 1,
            'purchase_id' => $purchaseDeal?->id,
            'sale_id' => $saleDeal?->id,
            'status' => 'OPEN',
            'description' => $request->input('description'),
            'mode_of_transport' => $request->input('mode_of_transport', 'SEA'),
            'weight_tolerance' => $request->input('weight_tolerance') ? (float) $request->input('weight_tolerance') : null,
            'active' => true,
            'version' => 0,
        ]);

        try {
            $contract->orderCode = $this->orderCodeService->orderCodeGenerator($contract);
            $contract->save();
        } catch (\Throwable $e) {
            $contract->orderCode = sprintf('ME-COM%s-%d', date('y'), $contract->id);
            $contract->save();
        }

        // Auto-generate initial documents for the first stage
        try {
            $this->docService->ensureDefaultDocumentsForContract($contract, Auth::id());
        } catch (\Throwable $e) {
            // Log but don't fail contract creation
        }

        $this->auditService->register('CONTRACT', $contract->id, 'CREATE', json_encode($contract));

        return redirect()->route('contracts.board', ['modelId' => $firstStage?->model_id])
            ->with('success', "Contract {$contract->orderCode} created successfully!");
    }

    public function cancel($id)
    {
        $contract = Contract::findOrFail($id);
        $contract->contractStatus = 'CANCELLED';
        $contract->status = 'CANCELLED';
        if (request()->filled('cancellationReason') || request()->filled('cancellation_reason')) {
            $reason = request()->input('cancellationReason') ?: request()->input('cancellation_reason');
            $contract->cancellation_reason = $reason;
            $contract->cancellationReason = $reason;
        }
        $contract->cancellation_date = now();
        $contract->cancellationDate = now();
        $contract->save();

        $this->auditService->register('CONTRACT', $contract->id, 'CANCEL', null);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Contract {$contract->orderCode} was cancelled"
            ]);
        }
        return back()->with('info', "Contract {$contract->orderCode} was cancelled");
    }

    public function close($id)
    {
        $contract = Contract::findOrFail($id);
        if ($contract->type === 'BUY') {
            try {
                $this->associationService->verifyPurchaseContractSaleAssociations($contract->id);
            } catch (\Throwable $e) {
                if (request()->expectsJson() || request()->ajax()) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                }
                return back()->with('error', $e->getMessage());
            }
        }

        $contract->contractStatus = 'CLOSED';
        $contract->status = 'CLOSED';
        $contract->close_date = now();
        $contract->closeDate = now();
        $contract->finishDate = now();
        $contract->save();

        $this->auditService->register('CONTRACT', $contract->id, 'CLOSE', null);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Contract {$contract->orderCode} finished successfully"
            ]);
        }
        return back()->with('success', "Contract {$contract->orderCode} was closed");
    }

    public function reactivate($id)
    {
        $contract = Contract::findOrFail($id);

        $contract->status = 'OPEN';
        $contract->contractStatus = 'OPEN';
        $contract->close_date = null;
        $contract->closeDate = null;
        $contract->finishDate = null;
        $contract->cancellation_date = null;
        $contract->cancellationDate = null;
        $contract->cancellation_reason = null;
        $contract->cancellationReason = null;
        $contract->active = true;

        if (empty($contract->stage_id) || $contract->stage_id <= 0) {
            $contract->stage_id = 1;
        }

        $contract->save();

        try {
            $this->auditService->register('CONTRACT', $contract->id, 'REACTIVATE', "Contract {$contract->orderCode} was reactivated", Auth::id());
        } catch (\Throwable $e) {}

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Contract {$contract->orderCode} has been reactivated successfully",
                'contract' => $contract
            ]);
        }

        return redirect()->route('contracts.show', $contract->id)->with('success', "Contract {$contract->orderCode} has been reactivated successfully!");
    }

    public function duplicate($id)
    {
        $original = Contract::with(['purchase.products', 'sale.products', 'stage'])->findOrFail($id);

        $newContract = $original->replicate([
            'orderCode', 'order_code', 'created_at', 'updated_at'
        ]);
        $newContract->status = 'IN_PROGRESS';
        $newContract->contractStatus = 'IN_PROGRESS';
        $newContract->save();

        if ($original->purchase) {
            $newPurchase = $original->purchase->replicate(['created_at', 'updated_at']);
            $newPurchase->save();

            if ($original->purchase->products) {
                foreach ($original->purchase->products as $p) {
                    $newP = $p->replicate(['created_at', 'updated_at']);
                    $newP->deal_id = $newPurchase->id;
                    $newP->save();
                    try {
                        $newPurchase->products()->attach($newP->id);
                    } catch (\Throwable $e) {}
                }
            }
            $newContract->purchase_id = $newPurchase->id;
        }

        if ($original->sale) {
            $newSale = $original->sale->replicate(['created_at', 'updated_at']);
            $newSale->save();

            if ($original->sale->products) {
                foreach ($original->sale->products as $p) {
                    $newP = $p->replicate(['created_at', 'updated_at']);
                    $newP->deal_id = $newSale->id;
                    $newP->save();
                    try {
                        $newSale->products()->attach($newP->id);
                    } catch (\Throwable $e) {}
                }
            }
            $newContract->sale_id = $newSale->id;
        }

        try {
            $newContract->orderCode = $this->orderCodeService->orderCodeGenerator($newContract);
            $newContract->save();
        } catch (\Throwable $e) {
            $newContract->orderCode = sprintf('ME-COM%s-%d', date('y'), $newContract->id);
            $newContract->save();
        }

        try {
            $this->docService->ensureDefaultDocumentsForContract($newContract, Auth::id());
        } catch (\Throwable $e) {}

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Contract duplicated successfully as {$newContract->orderCode}",
                'contract' => $newContract
            ]);
        }

        return redirect()->route('contracts.board', ['modelId' => $newContract->stage?->model_id])
            ->with('success', "Contract duplicated as {$newContract->orderCode}!");
    }

    public function addComment(Request $request, $id)
    {
        $request->validate(['message' => 'required|string']);

        $data = [
            'contract_id' => $id,
            'message' => $request->input('message'),
            'time' => now(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('comments', 'id_member')) {
            $data['id_member'] = Auth::id() ?: 1;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('comments', 'user_id')) {
            $data['user_id'] = Auth::id() ?: 1;
        }

        $comment = Comment::create($data);
        $comment->load('user');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'comment' => [
                    'id' => $comment->id,
                    'message' => $comment->message,
                    'userName' => Auth::user()?->name ?? 'User',
                    'time' => now()->format('d M y H:i'),
                ]
            ]);
        }

        return back()->with('success', 'Comment added');
    }

    public function toggleCheckitem($itemId)
    {
        $item = Checkitem::findOrFail($itemId);
        $item->checked = !$item->checked;
        $item->save();

        return response()->json(['checked' => $item->checked]);
    }

    public function generateDoc(Request $request, $contractId)
    {
        $contract = Contract::findOrFail($contractId);
        $template = Template::findOrFail($request->input('template_id'));

        try {
            $doc = $this->docService->render($template, $contract, Auth::id());
            return back()->with('success', "Document {$doc->fileName} generated successfully!");
        } catch (\Throwable $e) {
            return back()->with('error', "Document generation failed: " . $e->getMessage());
        }
    }

    public function viewDocument($id)
    {
        $file = GeneratedFile::findOrFail($id);
        $contract = $file->contract;

        $backUrl = route('contracts.index');
        if ($contract) {
            $stageId = $contract->stage_id ?? 1;
            $backUrl = url('/contracts/models/' . $stageId);
        }

        $invoiceDiff = null;
        if ($contract && str_starts_with($file->name, 'COMMERCIAL_INVOICE_')) {
            $invoiceDiff = $this->docService->getInvoiceDifference($contract);
        }

        return view('contracts.documents.view', [
            'document' => $file,
            'html' => $file->html,
            'contract' => $contract,
            'backUrl' => $backUrl,
            'invoiceDiff' => $invoiceDiff,
        ]);
    }

    public function downloadDocument($id)
    {
        $file = GeneratedFile::findOrFail($id);
        $fileName = $file->name . '.html';
        return response($file->html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function updateDocument(Request $request, $id)
    {
        $file = GeneratedFile::findOrFail($id);

        // Record version snapshot in audit logs
        try {
            $dataIdCol = \Illuminate\Support\Facades\Schema::hasColumn('logs', 'data_id') ? 'data_id' : 'dataId';
            $version = Log::where('module', 'GENERATED_FILE')->where($dataIdCol, $file->id)->count() + 1;
            $history = json_encode([
                'id' => $file->id,
                'version' => $version,
                'name' => $file->name,
                'content' => base64_encode($file->html ?? ''),
                'html' => $file->html ?? '',
                'contractId' => $file->contract_id,
            ]);
            $this->auditService->register('GENERATED_FILE', $file->id, 'UPDATED', $history, Auth::id());
        } catch (\Throwable $e) {}

        if ($request->has('html')) {
            $file->html = $request->input('html');
        } elseif ($request->has('content')) {
            $file->content = $request->input('content');
        }
        $file->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Document updated successfully',
                'file' => $file
            ]);
        }
        return back()->with('success', 'Document updated successfully');
    }

    public function regenerateDocument(Request $request, $id)
    {
        $file = GeneratedFile::findOrFail($id);
        $contract = $file->contract ?: Contract::findOrFail($request->input('contract_id', $file->contract_id));

        // Record version snapshot before regenerate
        try {
            $dataIdCol = \Illuminate\Support\Facades\Schema::hasColumn('logs', 'data_id') ? 'data_id' : 'dataId';
            $version = Log::where('module', 'GENERATED_FILE')->where($dataIdCol, $file->id)->count() + 1;
            $history = json_encode([
                'id' => $file->id,
                'version' => $version,
                'name' => $file->name,
                'content' => base64_encode($file->html ?? ''),
                'html' => $file->html ?? '',
                'contractId' => $file->contract_id,
            ]);
            $this->auditService->register('GENERATED_FILE', $file->id, 'UPDATED', $history, Auth::id());
        } catch (\Throwable $e) {}

        try {
            $this->docService->regenerate($file, $contract, Auth::id());
            $diff = $this->docService->getInvoiceDifference($contract);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Document updated & overwritten successfully',
                    'file' => $file,
                    'diff' => $diff,
                ]);
            }
            return back()->with('success', 'Document updated & overwritten successfully');
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to regenerate document: ' . $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Failed to regenerate document: ' . $e->getMessage());
        }
    }

    public function deleteDocument($id)
    {
        $file = GeneratedFile::findOrFail($id);
        $file->active = false;
        $file->save();

        try {
            $this->auditService->register('GENERATED_FILE', $file->id, 'DELETED', "Document {$file->name} was deleted", Auth::id());
        } catch (\Throwable $e) {}

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Document {$file->name} deleted successfully"
            ]);
        }
        return back()->with('success', "Document {$file->name} deleted successfully");
    }

    public function documentVersions($id)
    {
        $file = GeneratedFile::findOrFail($id);
        $dataIdCol = \Illuminate\Support\Facades\Schema::hasColumn('logs', 'data_id') ? 'data_id' : 'dataId';
        $logs = Log::with('user')
            ->where('module', 'GENERATED_FILE')
            ->where($dataIdCol, $file->id)
            ->orderBy('id', 'desc')
            ->get();

        $versions = $logs->map(function ($log) {
            $data = json_decode($log->history, true) ?: [];
            $rawHtml = '';
            if (!empty($data['html'])) {
                $rawHtml = $data['html'];
            } elseif (!empty($data['content'])) {
                $decoded = base64_decode($data['content'], true);
                $rawHtml = $decoded !== false ? $decoded : $data['content'];
            }
            return [
                'id' => $log->id,
                'version' => $data['version'] ?? 1,
                'userName' => $log->user?->name ?? 'User',
                'dateTime' => $log->date_time ? \Carbon\Carbon::parse($log->date_time)->format('d M y H:i:s') : '',
                'action' => $log->action,
                'html' => $rawHtml,
            ];
        });

        return response()->json([
            'success' => true,
            'file' => [
                'id' => $file->id,
                'name' => $file->name,
                'html' => $file->html,
            ],
            'versions' => $versions
        ]);
    }

    public function restoreDocumentVersion(Request $request, $id)
    {
        $file = GeneratedFile::findOrFail($id);
        $logId = $request->input('log_id');
        $log = Log::findOrFail($logId);
        $data = json_decode($log->history, true) ?: [];

        $rawHtml = '';
        if (!empty($data['html'])) {
            $rawHtml = $data['html'];
        } elseif (!empty($data['content'])) {
            $decoded = base64_decode($data['content'], true);
            $rawHtml = $decoded !== false ? $decoded : $data['content'];
        }

        if (empty($rawHtml)) {
            return response()->json(['success' => false, 'message' => 'No content found in this version'], 422);
        }

        // Save current as version before restoring
        try {
            $currentVersion = Log::where('module', 'GENERATED_FILE')->where('data_id', $file->id)->count() + 1;
            $history = json_encode([
                'id' => $file->id,
                'version' => $currentVersion,
                'name' => $file->name,
                'content' => base64_encode($file->html ?? ''),
                'html' => $file->html ?? '',
                'contractId' => $file->contract_id,
            ]);
            $this->auditService->register('GENERATED_FILE', $file->id, 'UPDATED', $history, Auth::id());
        } catch (\Throwable $e) {}

        $file->html = $rawHtml;
        $file->save();

        return response()->json([
            'success' => true,
            'message' => 'Document restored to version ' . ($data['version'] ?? ''),
            'file' => $file
        ]);
    }

    /**
     * Get the difference between Proforma Invoice and Commercial Invoice.
     */
    public function getInvoiceDiff($id)
    {
        $contract = Contract::with('generatedFiles')->findOrFail($id);
        $diff = $this->docService->getInvoiceDifference($contract);
        return response()->json($diff);
    }

    /**
     * Automate creation of Credit Note or Debit Note based on difference between
     * Proforma Invoice and Commercial Invoice totals.
     */
    public function createInvoiceNote(Request $request, $id)
    {
        $contract = Contract::with([
            'sale.products.product',
            'sale.currency',
            'sale.metaCompany',
            'sale.contact',
            'sale.address',
            'purchase.products.product',
            'purchase.currency',
            'purchase.metaCompany',
            'purchase.contact',
            'purchase.address',
            'generatedFiles',
        ])->findOrFail($id);

        $diff = $this->docService->getInvoiceDifference($contract);

        if (!$diff['has_difference']) {
            return response()->json([
                'success' => false,
                'message' => 'No difference between Proforma Invoice and Commercial Invoice totals.',
            ], 422);
        }

        $type = $request->input('type') ?: $diff['type']; // 'CREDIT' or 'DEBIT'
        $amount = (float)$diff['amount'];
        $currency = $diff['currency'];

        // Find or create DetachedNote
        $note = DetachedNote::where('contract_id', $contract->id)
            ->where('kind', $type)
            ->first();

        $complementText = 'Automated ' . ($type === 'CREDIT' ? 'Credit' : 'Debit') . ' Note: Difference between Proforma (' . $currency . ' ' . number_format($diff['proforma_total'], 2) . ') and Commercial Invoice (' . $currency . ' ' . number_format($diff['commercial_total'], 2) . ')';

        if (!$note) {
            $note = DetachedNote::create([
                'kind' => $type,
                'contract_id' => $contract->id,
                'complement' => $complementText,
            ]);
        } else {
            $note->complement = $complementText;
            $note->save();
        }

        // Deal product for detail item
        $dealProduct = $contract->sale?->products?->first() ?? $contract->purchase?->products?->first();

        // Clear existing details and re-create with exact difference
        $note->details()->delete();

        DetachedNoteDetail::create([
            'detached_note_id' => $note->id,
            'credit_debit_type_id' => 11, // Discrepancy in Quantity Identified During Receipt of Goods / Invoice discrepancy
            'deal_product_id' => $dealProduct?->id,
            'container' => null,
            'amount' => $amount,
            'complement' => 'Invoice discrepancy adjustment: ' . $diff['reason'],
        ]);

        // Determine user for signature & stamp (auth user -> contract user -> default 1)
        $userId = $request->input('user_id') ?: (Auth::id() ?: ($contract->user_id ?: 1));

        // Generate or update the document
        $note->load(['details.dealProduct.product', 'details.creditDebitType', 'contract.purchase', 'contract.sale']);
        $file = $this->docService->generateForDetachedNote($note, $userId);

        // Recalculate updated difference
        $contract->load('generatedFiles');
        $updatedDiff = $this->docService->getInvoiceDifference($contract);

        return response()->json([
            'success' => true,
            'message' => ($type === 'CREDIT' ? 'Credit Note' : 'Debit Note') . ' generated successfully for ' . $currency . ' ' . number_format($amount, 2),
            'note' => $note,
            'file' => [
                'id' => $file->id,
                'name' => $file->name,
                'html' => $file->html,
                'content' => $file->content,
            ],
            'diff' => $updatedDiff,
        ]);
    }

    public function show($id)
    {
        $contract = Contract::with([
            'stage',
            'purchase.metaCompany',
            'purchase.contact',
            'purchase.address',
            'purchase.contactRepresentative',
            'purchase.paymentAccount',
            'purchase.paymentType',
            'purchase.paymentTermsType',
            'purchase.products.product',
            'sale.metaCompany',
            'sale.contact',
            'sale.address',
            'sale.contactRepresentative',
            'sale.paymentAccount',
            'sale.paymentType',
            'sale.paymentTermsType',
            'sale.products.product',
            'generatedFiles',
            'uploadedFiles',
            'packingLists.packs.packType',
            'packingLists.packs.product',
            'comments.user',
        ])->where('id', $id)->orWhere('order_code', $id)->firstOrFail();

        $this->docService->ensureDefaultDocumentsForContract($contract);
        $contract->load('generatedFiles');

        $activities = Log::with('user')
            ->where('module', 'CONTRACT')
            ->where('data_id', $contract->id)
            ->orderBy('date_time', 'desc')
            ->get();

        return view('contracts.show', compact('contract', 'activities'));
    }
}
