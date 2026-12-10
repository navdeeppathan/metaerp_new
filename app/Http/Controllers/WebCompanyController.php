<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\Company;
use App\Models\Country;
use App\Models\Address;
use App\Models\BankAccount;
use App\Models\Representative;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WebCompanyController extends Controller
{
    public function index(Request $request)
    {
        $query = Company::where('active', true);

        $search = $request->input('q') ?? $request->input('search');
        if (!empty($search)) {
            $query->where(function($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
                if (Schema::hasColumn('companies', 'vat_number')) {
                    $sub->orWhere('vat_number', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('companies', 'vatNumber')) {
                    $sub->orWhere('vatNumber', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('companies', 'company_number')) {
                    $sub->orWhere('company_number', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('companies', 'companyNumber')) {
                    $sub->orWhere('companyNumber', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('companies', 'phone_number')) {
                    $sub->orWhere('phone_number', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('companies', 'phoneNumber')) {
                    $sub->orWhere('phoneNumber', 'like', "%{$search}%");
                }
            });
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $vatCol = Schema::hasColumn('companies', 'vat_number') ? 'vat_number' : 'vatNumber';
        $compNumCol = Schema::hasColumn('companies', 'company_number') ? 'company_number' : 'companyNumber';
        $phoneCol = Schema::hasColumn('companies', 'phone_number') ? 'phone_number' : 'phoneNumber';
        $allowedSorts = [
            'name' => 'name',
            'code' => 'code',
            'vat' => $vatCol,
            'company_number' => $compNumCol,
            'phone_number' => $phoneCol,
        ];
        $sort = $request->input('sort', 'name');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $companies = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();
        $countries = Country::where('active', true)->orderBy('name')->get();
        return view('companies.index', compact('companies', 'countries', 'sort', 'dir'));
    }

    public function create()
    {
        $company = new Company();
        $countries = Country::where('active', true)->orderBy('name')->get();
        return view('companies.create', compact('company', 'countries'));
    }

    public function show($id)
    {
        $company = Company::with(['address', 'bankAccounts'])->findOrFail($id);
        $countries = Country::where('active', true)->orderBy('name')->get();
        $mediaPreviews = [
            'logo' => $this->resolveCompanyMediaUri($company, 'logo'),
            'stamp' => $this->resolveCompanyMediaUri($company, 'stamp'),
            'footer' => $this->resolveCompanyMediaUri($company, 'footer'),
        ];
        return view('companies.create', compact('company', 'countries', 'mediaPreviews'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'code' => 'required|string|min:2|max:64',
            'companyNumber' => 'required|string|min:2|max:100',
            'vatNumber' => 'required|string|min:2|max:100',
            'eoriNumber' => 'nullable|string',
            'phoneNumber' => 'required|string|max:50',
            'faxNumber' => 'nullable|string',
            'email' => 'required|email',
            'domain' => 'required|string|min:5|max:255',
            'webSite' => ['required', 'string', 'regex:/^((http|https):\/\/)?(www\.)?[a-zA-Z0-9_-]+(\.[a-zA-Z]+)+(\/[^\s]*)?$/'],
            'countryId' => 'nullable|exists:countries,id',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
            'stamp' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
            'footer' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
        ], [
            'name.required' => 'You must enter a company name',
            'name.min' => 'The company name must be at least 2 characters',
            'code.required' => 'You must enter a code',
            'code.min' => 'The company code must be at least 2 characters',
            'companyNumber.required' => 'You must enter a company number',
            'companyNumber.min' => 'The company number must be at least 2 characters',
            'vatNumber.required' => 'You must enter a company VAT number',
            'vatNumber.min' => 'The company VAT number must be at least 2 characters',
            'phoneNumber.required' => 'You must enter a phone number',
            'email.required' => 'You must enter a company email',
            'email.email' => 'You must enter a valid email',
            'domain.required' => 'You must enter a company domain name',
            'domain.min' => 'The company domain name must be at least 5 characters',
            'webSite.required' => 'You must enter a website',
            'webSite.regex' => 'You must enter a correct website',
        ]);

        $company = Company::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'company_number' => $validated['companyNumber'] ?? null,
            'vat_number' => $validated['vatNumber'] ?? null,
            'eori_number' => $validated['eoriNumber'] ?? null,
            'phone_number' => $validated['phoneNumber'] ?? null,
            'fax_number' => $validated['faxNumber'] ?? null,
            'email' => $validated['email'] ?? null,
            'domain_name' => $validated['domain'] ?? null,
            'web_site' => $validated['webSite'] ?? null,
            'country_id' => $validated['countryId'] ?? null,
            'country_company_id' => $validated['countryId'] ?? null,
            'active' => 1,
        ]);

        $this->saveUploadedCompanyMedia($request, $company);

        // Address handling
        if ($request->filled('addressName') || $request->filled('addressLine1') || $request->filled('city')) {
            $addr = Address::create([
                'active' => true,
                'address_name' => $request->input('addressName', 'Main Office'),
                'address_line1' => $request->input('addressLine1'),
                'address_line2' => $request->input('addressLine2'),
                'state' => $request->input('state'),
                'city' => $request->input('city'),
                'postal_code' => $request->input('postalCode'),
                'postal_box' => $request->input('postalBox'),
                'for_google_maps_search' => $request->input('forGoogleMapsSearch'),
                'country_id' => $validated['countryId'] ?? null,
            ]);
            $company->address_id = $addr->id;
            $company->save();
        }

        // Bank Accounts array handling (via companies_bank_accounts pivot)
        $this->syncCompanyBankAccounts($request, $company);

        return redirect()->route('companies.index')->with('success', 'Meta group data have been saved');
    }

    public function update(Request $request, $id)
    {
        $company = Company::findOrFail($id);

        $request->validate([
            'name' => 'required|string|min:2|max:255',
            'code' => 'required|string|min:2|max:64',
            'companyNumber' => 'required|string|min:2|max:100',
            'vatNumber' => 'required|string|min:2|max:100',
            'phoneNumber' => 'required|string|max:50',
            'email' => 'required|email',
            'domain' => 'required|string|min:5|max:255',
            'webSite' => ['required', 'string', 'regex:/^((http|https):\/\/)?(www\.)?[a-zA-Z0-9_-]+(\.[a-zA-Z]+)+(\/[^\s]*)?$/'],
            'logo' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
            'stamp' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
            'footer' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
        ], [
            'name.required' => 'You must enter a company name',
            'name.min' => 'The company name must be at least 2 characters',
            'code.required' => 'You must enter a code',
            'code.min' => 'The company code must be at least 2 characters',
            'companyNumber.required' => 'You must enter a company number',
            'companyNumber.min' => 'The company number must be at least 2 characters',
            'vatNumber.required' => 'You must enter a company VAT number',
            'vatNumber.min' => 'The company VAT number must be at least 2 characters',
            'phoneNumber.required' => 'You must enter a phone number',
            'email.required' => 'You must enter a company email',
            'email.email' => 'You must enter a valid email',
            'domain.required' => 'You must enter a company domain name',
            'domain.min' => 'The company domain name must be at least 5 characters',
            'webSite.required' => 'You must enter a website',
            'webSite.regex' => 'You must enter a correct website',
        ]);

        $company->update($request->only([
            'name', 'code', 'companyNumber', 'vatNumber', 'eoriNumber',
            'phoneNumber', 'faxNumber', 'email', 'domain', 'webSite', 'countryId',
            'company_number', 'vat_number', 'eori_number', 'phone_number', 'fax_number',
            'domain_name', 'web_site', 'website', 'country_id', 'country_company_id',
            'active',
        ]));

        $this->saveUploadedCompanyMedia($request, $company);

        // Address handling
        if ($company->address) {
            $company->address->update([
                'address_name' => $request->input('addressName'),
                'address_line1' => $request->input('addressLine1'),
                'address_line2' => $request->input('addressLine2'),
                'state' => $request->input('state'),
                'city' => $request->input('city'),
                'postal_code' => $request->input('postalCode'),
                'postal_box' => $request->input('postalBox'),
                'for_google_maps_search' => $request->input('forGoogleMapsSearch'),
                'country_id' => $request->input('countryId') ?: $company->address->country_id,
            ]);
        } elseif ($request->filled('addressName') || $request->filled('addressLine1') || $request->filled('city')) {
            $addr = Address::create([
                'active' => true,
                'address_name' => $request->input('addressName', 'Main Office'),
                'address_line1' => $request->input('addressLine1'),
                'address_line2' => $request->input('addressLine2'),
                'state' => $request->input('state'),
                'city' => $request->input('city'),
                'postal_code' => $request->input('postalCode'),
                'postal_box' => $request->input('postalBox'),
                'for_google_maps_search' => $request->input('forGoogleMapsSearch'),
                'country_id' => $request->input('countryId'),
            ]);
            $company->address_id = $addr->id;
            $company->save();
        }

        // Bank Accounts array handling (via companies_bank_accounts pivot)
        $this->syncCompanyBankAccounts($request, $company);

        return redirect()->route('companies.index')->with('success', 'Meta group data have been saved');
    }

    public function destroy($id)
    {
        $company = Company::findOrFail($id);
        $company->update(['active' => 0]);
        return redirect()->route('companies.index')->with('success', 'Meta group data have been removed');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (!empty($ids)) {
            Company::whereIn('id', $ids)->update(['active' => 0]);
        }
        return redirect()->route('companies.index')->with('success', 'Selected companies have been removed');
    }

    public function uploadMedia(Request $request, $id)
    {
        $company = Company::findOrFail($id);
        $type = $request->input('type'); // logo, footer, stamp

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store("companies/{$type}", 'public');
            $url = '/storage/' . $path;

            if ($type === 'logo') {
                $company->logoUrl = $url;
            } elseif ($type === 'footer') {
                $company->footer = $url;
            }
            $company->save();

            return back()->with('success', ucfirst($type) . ' uploaded successfully!');
        }

        return back()->with('error', 'No file was uploaded');
    }

    private function syncCompanyBankAccounts(Request $request, Company $company): void
    {
        if (!$request->has('bank_accounts') || !is_array($request->input('bank_accounts'))) {
            return;
        }

        $existingIds = $company->bankAccounts()->pluck('bankaccounts.id')->all();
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

        $company->bankAccounts()->sync($keepIds);
    }

    private function saveUploadedCompanyMedia(Request $request, Company $company): void
    {
        $dirty = false;

        foreach (['logo', 'stamp', 'footer'] as $type) {
            if (!$request->hasFile($type)) {
                continue;
            }

            $file = $request->file($type);
            $b64 = base64_encode(file_get_contents($file->getRealPath()));
            $archive = Archive::create(['content' => $b64]);
            $path = $file->store("companies/{$type}", 'public');
            $url = '/storage/' . $path;

            if ($type === 'logo') {
                $company->logo_file = $b64;
                $company->logo_name = $file->getClientOriginalName();
                $company->archive_logo_id = $archive->id;
                $company->logo_url = $url;
            } elseif ($type === 'stamp') {
                $company->stamp_file = $b64;
                $company->stamp_name = $file->getClientOriginalName();
                $company->archive_stamp_id = $archive->id;
            } elseif ($type === 'footer') {
                $company->footer_file = $b64;
                $company->footer_name = $file->getClientOriginalName();
                $company->archive_footer_id = $archive->id;
                $company->footer = $url;
            }
            $dirty = true;
        }

        if ($dirty) {
            $company->save();
        }
    }

    private function resolveCompanyMediaUri(Company $company, string $type): ?string
    {
        $fileCol = "{$type}_file";
        $archiveCol = "archive_{$type}_id";
        $b64 = $company->{$fileCol} ?? null;

        if (empty($b64) && !empty($company->{$archiveCol})) {
            $archive = Archive::find($company->{$archiveCol});
            if ($archive && !empty($archive->content)) {
                $b64 = $archive->content;
            }
        }

        if (!empty($b64)) {
            if (str_starts_with($b64, 'data:')) {
                return $b64;
            }
            $mime = str_starts_with($b64, 'iVBOR') ? 'image/png' : 'image/jpeg';
            return "data:{$mime};base64,{$b64}";
        }

        if ($type === 'logo' && !empty($company->logo_url) && str_starts_with($company->logo_url, '/')) {
            return asset(ltrim($company->logo_url, '/'));
        }
        if ($type === 'footer' && !empty($company->footer) && str_starts_with($company->footer, '/')) {
            return asset(ltrim($company->footer, '/'));
        }

        return null;
    }
}
