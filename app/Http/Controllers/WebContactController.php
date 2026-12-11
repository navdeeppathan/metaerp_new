<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\Log;
use App\Models\Product;
use App\Models\Representative;
use App\Models\Type;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WebContactController extends Controller
{
    public function index(Request $request)
    {
        $query = Contact::with(['country', 'metaCompany'])->where('active', true);

        $search = $request->input('q') ?? $request->input('search');
        if (!empty($search)) {
            $query->where(function($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code_meta', 'like', "%{$search}%")
                    ->orWhere('vat', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'name' => 'name',
            'code_meta' => 'code_meta',
            'vat' => 'vat',
            'country' => 'country',
        ];
        $sort = $request->input('sort', 'name');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sort === 'country') {
            $query->orderBy(
                Country::select('name')->whereColumn('countries.id', 'contacts.country_id')->limit(1),
                $dir
            );
        } else {
            $query->orderBy($allowedSorts[$sort], $dir);
        }

        $contacts = $query->paginate($perPage)->withQueryString();
        return view('contacts.index', compact('contacts', 'sort', 'dir'));
    }

    public function create()
    {
        $contact = new Contact();
        $companies = Company::where('active', true)->orderBy('name')->get();
        $countries = Country::where('active', true)->orderBy('name')->get();
        $products = Product::where('active', true)->orderBy('name')->get();
        $types = Type::orderBy('id')->get();
        $languages = Language::orderBy('id')->get();
        $allowedCompanyIds = $this->getAllowedContactCompanyIds($companies);
        $activities = Log::with('user')
            ->where('module', 'CONTACT')
            ->where('data_id', $contact->id)
            ->orderByDesc('date_time')
            ->get();

        return view('contacts.create', compact('contact', 'companies', 'countries', 'products', 'types', 'languages', 'allowedCompanyIds', 'activities'));
    }

    public function show($id)
    {
        $contact = Contact::with(['country', 'metaCompany', 'addresses.representatives', 'products', 'bankAccounts', 'language', 'types'])->findOrFail($id);
        $companies = Company::where('active', true)->orderBy('name')->get();
        $countries = Country::where('active', true)->orderBy('name')->get();
        $products = Product::where('active', true)->orderBy('name')->get();
        $types = Type::orderBy('id')->get();
        $languages = Language::orderBy('id')->get();
        $allowedCompanyIds = $this->getAllowedContactCompanyIds($companies);
        $activities = Log::with('user')
            ->where('module', 'CONTACT')
            ->where('data_id', $contact->id)
            ->orderByDesc('date_time')
            ->get();

        return view('contacts.create', compact('contact', 'companies', 'countries', 'products', 'types', 'languages', 'allowedCompanyIds', 'activities'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:5|max:255',
            'companyId' => 'nullable|exists:companies,id',
            'type_id' => 'nullable|exists:types,id',
            'language_id' => 'required|exists:languages,id',
            'countryId' => 'required|exists:countries,id',
            'codeMeta' => 'nullable|string|max:64',
            'registration' => 'nullable|string',
            'vat' => 'nullable|string',
            'eoriNumber' => 'nullable|string',
            'website' => 'nullable|string',
            'additionalInformation' => 'nullable|string',
            'product_id' => 'nullable|exists:products,id',
        ], [
            'name.required' => 'You must enter a name',
            'name.min' => 'Name must be at least 5 characters',
            'language_id.required' => 'You must select a template language',
            'countryId.required' => 'You must select a country',
        ]);

        if ($addressErrors = $this->validateContactAddresses($request)) {
            return back()->withErrors($addressErrors)->withInput();
        }

        if (!empty($validated['companyId'])) {
            $allowed = $this->getAllowedContactCompanyIds();
            if (!in_array((int) $validated['companyId'], $allowed, true)) {
                return back()->withErrors(['companyId' => "You don't have permission to edit for this company"])->withInput();
            }
        }

        $contact = Contact::create([
            'name' => $validated['name'],
            'company_id' => $validated['companyId'] ?? null,
            'country_id' => $validated['countryId'],
            'language_id' => $validated['language_id'] ?? null,
            'code_meta' => $validated['codeMeta'] ?? null,
            'registration' => $validated['registration'] ?? null,
            'vat' => $validated['vat'] ?? null,
            'eori_number' => $validated['eoriNumber'] ?? null,
            'website' => $validated['website'] ?? null,
            'additional_information' => $validated['additionalInformation'] ?? null,
            'active' => $request->has('active') ? 1 : 0,
        ]);

        $this->syncContactTypes($request, $contact);
        if ($request->filled('product_id')) {
            $contact->products()->sync([$request->input('product_id')]);
        }
        $this->syncContactAddresses($request, $contact);
        $this->syncContactBankAccounts($request, $contact);
        app(AuditLogService::class)->register('CONTACT', $contact->id, 'CREATED');

        return redirect()->route('contacts.index')->with('success', 'Contact data have been saved');
    }

    public function update(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|min:5|max:255',
            'companyId' => 'nullable|exists:companies,id',
            'type_id' => 'nullable|exists:types,id',
            'language_id' => 'required|exists:languages,id',
            'countryId' => 'required|exists:countries,id',
            'codeMeta' => 'nullable|string|max:64',
            'registration' => 'nullable|string',
            'vat' => 'nullable|string',
            'eoriNumber' => 'nullable|string',
            'website' => 'nullable|string',
            'additionalInformation' => 'nullable|string',
            'product_id' => 'nullable|exists:products,id',
        ], [
            'name.required' => 'You must enter a name',
            'name.min' => 'Name must be at least 5 characters',
            'language_id.required' => 'You must select a template language',
            'countryId.required' => 'You must select a country',
        ]);

        if ($addressErrors = $this->validateContactAddresses($request)) {
            return back()->withErrors($addressErrors)->withInput();
        }

        if (!empty($validated['companyId'])) {
            $allowed = $this->getAllowedContactCompanyIds();
            if (!in_array((int) $validated['companyId'], $allowed, true)) {
                return back()->withErrors(['companyId' => "You don't have permission to edit for this company"])->withInput();
            }
        }

        $contact->update([
            'name' => $validated['name'],
            'company_id' => $validated['companyId'] ?? null,
            'country_id' => $validated['countryId'],
            'language_id' => $validated['language_id'] ?? null,
            'code_meta' => $validated['codeMeta'] ?? null,
            'registration' => $validated['registration'] ?? null,
            'vat' => $validated['vat'] ?? null,
            'eori_number' => $validated['eoriNumber'] ?? null,
            'website' => $validated['website'] ?? null,
            'additional_information' => $validated['additionalInformation'] ?? null,
            'active' => $request->has('active') ? 1 : 0,
        ]);

        $this->syncContactTypes($request, $contact);
        if ($request->has('product_id')) {
            $contact->products()->sync(array_filter([$request->input('product_id')]));
        }
        $this->syncContactAddresses($request, $contact);
        $this->syncContactBankAccounts($request, $contact);
        app(AuditLogService::class)->register('CONTACT', $contact->id, 'UPDATED');

        return redirect()->route('contacts.index')->with('success', 'Contact data have been updated');
    }

    public function destroy($id)
    {
        $contact = Contact::findOrFail($id);
        $contact->update(['active' => 0]);
        return redirect()->route('contacts.index')->with('success', 'Contact data have been removed');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (!empty($ids)) {
            Contact::whereIn('id', $ids)->update(['active' => 0]);
        }
        return redirect()->route('contacts.index')->with('success', 'Selected contacts have been removed');
    }

    private function getAllowedContactCompanyIds($companies = null): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        if ($user->role === 'ROLE_ADMIN' || strtolower((string) $user->username) === 'root@root.com') {
            $companies = $companies ?? Company::where('active', true)->get();
            return $companies->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $user->loadMissing('permissions.accessGroup.accesses');
        $allowed = [];
        foreach ($user->permissions as $perm) {
            if (!$perm->company_id || !$perm->accessGroup) {
                continue;
            }
            $hasFullContact = $perm->accessGroup->accesses->contains(function ($acc) {
                return $acc->active
                    && strtoupper((string) $acc->module) === 'CONTACT'
                    && strtoupper((string) $acc->access_type) === 'FULL';
            });
            if ($hasFullContact) {
                $allowed[] = (int) $perm->company_id;
            }
        }

        return array_values(array_unique($allowed));
    }

    private function syncContactTypes(Request $request, Contact $contact): void
    {
        if (!$request->has('type_id') && !$request->has('type_ids')) {
            return;
        }

        $typeIds = $request->input('type_ids', []);
        if (!is_array($typeIds)) {
            $typeIds = [$typeIds];
        }
        if ($request->filled('type_id')) {
            $typeIds[] = $request->input('type_id');
        }
        $typeIds = array_values(array_unique(array_filter(array_map('intval', $typeIds))));

        DB::table('contact_type_ids')->where('contact_id', $contact->id)->delete();
        foreach ($typeIds as $tid) {
            DB::table('contact_type_ids')->insert([
                'contact_id' => $contact->id,
                'type_ids' => $tid,
            ]);
        }
    }

    private function validateContactAddresses(Request $request): array
    {
        $addresses = $request->input('addresses');
        if (!is_array($addresses)) {
            return [];
        }

        $errors = [];
        foreach ($addresses as $idx => $addrData) {
            if (!is_array($addrData)) {
                continue;
            }
            $cp = is_array($addrData['contact_person'] ?? null) ? $addrData['contact_person'] : [];
            $hasAny = !empty($addrData['id'])
                || trim((string) ($addrData['addressName'] ?? '')) !== ''
                || trim((string) ($addrData['addressLine1'] ?? '')) !== ''
                || trim((string) ($addrData['addressLine2'] ?? '')) !== ''
                || trim((string) ($addrData['country_id'] ?? '')) !== ''
                || trim((string) ($addrData['state'] ?? '')) !== ''
                || trim((string) ($addrData['city'] ?? '')) !== ''
                || trim((string) ($addrData['postalCode'] ?? '')) !== ''
                || trim((string) ($addrData['postalBox'] ?? '')) !== ''
                || trim((string) ($addrData['forGoogleMapsSearch'] ?? '')) !== ''
                || trim((string) ($cp['name'] ?? '')) !== ''
                || trim((string) ($cp['email'] ?? '')) !== ''
                || trim((string) ($cp['phone'] ?? '')) !== '';

            if (!$hasAny) {
                continue;
            }

            $num = $idx + 1;
            if (trim((string) ($addrData['addressName'] ?? '')) === '') {
                $errors["addresses.{$idx}.addressName"] = "Address #{$num}: Address Name is required";
            }
            if (trim((string) ($addrData['addressLine1'] ?? '')) === '') {
                $errors["addresses.{$idx}.addressLine1"] = "Address #{$num}: Address Line 1 is required";
            }
            if (trim((string) ($addrData['country_id'] ?? '')) === '') {
                $errors["addresses.{$idx}.country_id"] = "Address #{$num}: Country is required";
            }
            if (trim((string) ($addrData['city'] ?? '')) === '') {
                $errors["addresses.{$idx}.city"] = "Address #{$num}: City is required";
            }
            if (trim((string) ($cp['name'] ?? '')) === '') {
                $errors["addresses.{$idx}.contact_person.name"] = "Address #{$num}: Contact Name is required";
            }
            if (trim((string) ($cp['phone'] ?? '')) === '') {
                $errors["addresses.{$idx}.contact_person.phone"] = "Address #{$num}: Phone number is required";
            }
        }

        return $errors;
    }

    private function syncContactAddresses(Request $request, Contact $contact): void
    {
        if (!$request->has('addresses') || !is_array($request->input('addresses'))) {
            return;
        }

        $existingIds = $contact->addresses()->pluck('addresses.id')->all();
        $keepIds = [];

        foreach ($request->input('addresses') as $addrData) {
            if (empty($addrData['addressName']) && empty($addrData['addressLine1']) && empty($addrData['city'])) {
                continue;
            }

            $attrs = [
                'active' => true,
                'address_name' => $addrData['addressName'] ?? 'Main Facility',
                'address_line1' => $addrData['addressLine1'] ?? null,
                'address_line2' => $addrData['addressLine2'] ?? null,
                'country_id' => !empty($addrData['country_id']) ? $addrData['country_id'] : $contact->country_id,
                'state' => $addrData['state'] ?? null,
                'city' => $addrData['city'] ?? null,
                'postal_code' => $addrData['postalCode'] ?? null,
                'postal_box' => $addrData['postalBox'] ?? null,
                'for_google_maps_search' => $addrData['forGoogleMapsSearch'] ?? null,
            ];

            $addr = null;
            if (!empty($addrData['id']) && in_array((int) $addrData['id'], $existingIds, true)) {
                $addr = Address::find((int) $addrData['id']);
                if ($addr) {
                    $addr->update($attrs);
                }
            }
            if (!$addr) {
                $addr = Address::create($attrs);
            }

            $keepIds[] = $addr->id;

            if (!empty($addrData['contact_person']['name'])) {
                $p = $addrData['contact_person'];
                $rep = $addr->representatives()->first();
                $repAttrs = [
                    'name' => $p['name'],
                    'job_title' => $p['job_title'] ?? null,
                    'email' => $p['email'] ?? null,
                    'phone' => $p['phone'] ?? null,
                    'phone2' => $p['phone2'] ?? null,
                    'mobile' => $p['mobile'] ?? null,
                ];
                if ($rep) {
                    $rep->update($repAttrs);
                } else {
                    $rep = Representative::create($repAttrs);
                    $addr->representatives()->syncWithoutDetaching([$rep->id]);
                }
            }
        }

        $contact->addresses()->sync($keepIds);
    }

    private function syncContactBankAccounts(Request $request, Contact $contact): void
    {
        if (!$request->has('bank_accounts') || !is_array($request->input('bank_accounts'))) {
            return;
        }

        $existingIds = $contact->bankAccounts()->pluck('bankaccounts.id')->all();
        $keepIds = [];

        foreach ($request->input('bank_accounts') as $accountData) {
            $hasData = !empty($accountData['name'])
                || !empty($accountData['accountNumber'])
                || !empty($accountData['iban'])
                || !empty($accountData['description'])
                || !empty($accountData['sortCode'])
                || !empty($accountData['swift']);

            if (!$hasData) {
                continue;
            }

            $attrs = [
                'description' => $accountData['description'] ?? null,
                'name' => $accountData['name'] ?: 'Primary Account',
                'sort_code' => $accountData['sortCode'] ?? null,
                'account_number' => $accountData['accountNumber'] ?? null,
                'iban' => $accountData['iban'] ?? null,
                'swift' => $accountData['swift'] ?? null,
            ];

            if (!empty($accountData['id']) && in_array((int) $accountData['id'], $existingIds, true)) {
                $ba = BankAccount::find((int) $accountData['id']);
                if ($ba) {
                    $ba->update($attrs);
                    $keepIds[] = $ba->id;
                    continue;
                }
            }

            $ba = BankAccount::create($attrs);
            $keepIds[] = $ba->id;
        }

        $contact->bankAccounts()->sync($keepIds);
    }
}
