<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Type;
use App\Models\CreditDebitType;
use App\Models\Currency;
use App\Models\Department;
use App\Models\PackType;
use App\Models\PaymentType;
use App\Models\PaymentTermsType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class WebSettingsController extends Controller
{
    // ==========================================
    // Countries
    // ==========================================

    public function countries(Request $request)
    {
        $query = Country::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('alpha2', 'like', "%{$search}%")
                  ->orWhere('alpha3', 'like', "%{$search}%")
                  ->orWhere('region', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'name' => 'name',
            'alpha2' => 'alpha2',
            'region' => 'region',
        ];
        $sort = $request->input('sort', 'name');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $countries = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.countries.index', compact('countries', 'sort', 'dir'));
    }

    public function createCountry()
    {
        return view('settings.countries.create', ['country' => null]);
    }

    public function showCountry($id)
    {
        $country = Country::findOrFail($id);

        return view('settings.countries.create', compact('country'));
    }

    public function storeCountry(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-\'.()]+$/'],
            'alpha2' => ['nullable', 'string', 'size:2', 'regex:/^[A-Za-z]{2}$/'],
            'alpha3' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'region' => ['required', 'string', 'min:3', 'max:191', 'regex:/^[A-Za-z\s\-]+$/'],
            'vat' => 'required|numeric|min:0',
        ], [
            'name.required' => 'You must enter a country name',
            'name.min' => 'The country name must be at least 2 characters',
            'name.regex' => 'The country name must contain only letters (no numbers)',
            'alpha2.size' => 'Abbreviation 2 must be 2 characters',
            'alpha2.regex' => 'Abbreviation 2 must contain only letters (no numbers)',
            'alpha3.size' => 'Abbreviation 3 must be 3 characters',
            'alpha3.regex' => 'Abbreviation 3 must contain only letters (no numbers)',
            'region.required' => 'You must enter a region',
            'region.min' => 'The region must be at least 3 characters',
            'region.regex' => 'The region must contain only letters (no numbers)',
            'vat.required' => 'You must enter a VAT',
            'vat.numeric' => 'VAT must be a valid number',
        ]);

        $data['active'] = 1;
        $data['version'] = 0;

        Country::create($data);

        return redirect()->route('settings.countries')->with('success', 'Country data have been saved');
    }

    public function updateCountry(Request $request, $id)
    {
        $country = Country::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-\'.()]+$/'],
            'alpha2' => ['nullable', 'string', 'size:2', 'regex:/^[A-Za-z]{2}$/'],
            'alpha3' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'region' => ['required', 'string', 'min:3', 'max:191', 'regex:/^[A-Za-z\s\-]+$/'],
            'vat' => 'required|numeric|min:0',
        ], [
            'name.required' => 'You must enter a country name',
            'name.min' => 'The country name must be at least 2 characters',
            'name.regex' => 'The country name must contain only letters (no numbers)',
            'alpha2.size' => 'Abbreviation 2 must be 2 characters',
            'alpha2.regex' => 'Abbreviation 2 must contain only letters (no numbers)',
            'alpha3.size' => 'Abbreviation 3 must be 3 characters',
            'alpha3.regex' => 'Abbreviation 3 must contain only letters (no numbers)',
            'region.required' => 'You must enter a region',
            'region.min' => 'The region must be at least 3 characters',
            'region.regex' => 'The region must contain only letters (no numbers)',
            'vat.required' => 'You must enter a VAT',
            'vat.numeric' => 'VAT must be a valid number',
        ]);

        $country->update($data);

        return redirect()->route('settings.countries')->with('success', 'Country data have been saved');
    }

    public function destroyCountry($id)
    {
        $country = Country::findOrFail($id);
        $country->delete();

        return redirect()->route('settings.countries')->with('success', 'Country data have been removed');
    }

    // ==========================================
    // Company Types
    // ==========================================

    private function ensureTypesTable(): void
    {
        try {
            if (!Schema::hasTable('types')) {
                Schema::create('types', function ($table) {
                    $table->id();
                    $table->string('name')->nullable();
                    $table->string('description')->nullable();
                    $table->boolean('active')->default(true);
                    $table->unsignedBigInteger('version')->default(0);
                });

                DB::table('types')->insert([
                    ['id' => 1, 'name' => 'Buyer', 'description' => 'Buyer', 'active' => 1, 'version' => 0],
                    ['id' => 2, 'name' => 'Seller', 'description' => 'Seller', 'active' => 1, 'version' => 0],
                    ['id' => 3, 'name' => 'Trader', 'description' => 'Trader', 'active' => 1, 'version' => 0],
                    ['id' => 4, 'name' => 'Metal Agent', 'description' => 'Metal Agent', 'active' => 1, 'version' => 0],
                    ['id' => 5, 'name' => 'Galvanizer', 'description' => 'Galvanizer', 'active' => 1, 'version' => 0],
                    ['id' => 6, 'name' => 'Recycler', 'description' => 'Recycler', 'active' => 1, 'version' => 0],
                    ['id' => 7, 'name' => 'Construction', 'description' => 'Construction', 'active' => 1, 'version' => 0],
                    ['id' => 8, 'name' => 'Shipping Agent', 'description' => 'Shipping Agent', 'active' => 1, 'version' => 0],
                    ['id' => 9, 'name' => 'Miscellaneous', 'description' => 'Miscellaneous', 'active' => 1, 'version' => 0],
                    ['id' => 10, 'name' => 'Chemical Lab Analysis', 'description' => 'Chemical Lab Analysis', 'active' => 1, 'version' => 0],
                    ['id' => 11, 'name' => 'Custom Broker', 'description' => 'Custom Broker', 'active' => 1, 'version' => 0],
                ]);
            }
        } catch (\Throwable $e) {
            // Ignore failure if user has no DDL permissions or schema query fails
        }
    }

    public function companyTypes(Request $request)
    {
        $this->ensureTypesTable();

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $search = $request->input('search') ?? $request->input('q');
        $sortCol = Schema::hasColumn('types', 'description') ? 'description' : 'name';
        $allowedSorts = [
            'id' => 'id',
            'description' => $sortCol,
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $companyTypes = null;
        try {
            if (Schema::hasTable('types')) {
                $query = Type::query();

                if (!empty($search)) {
                    $query->where(function ($q) use ($search) {
                        if (Schema::hasColumn('types', 'description')) {
                            $q->where('description', 'like', "%{$search}%");
                        }
                        if (Schema::hasColumn('types', 'name')) {
                            $q->orWhere('name', 'like', "%{$search}%");
                        }
                    });
                }

                $companyTypes = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();
            }
        } catch (\Throwable $e) {
            $companyTypes = null;
        }

        if (!$companyTypes) {
            // Graceful fallback when types table is missing or query throws
            $defaultTypes = collect([
                new Type(['id' => 1, 'name' => 'Buyer', 'description' => 'Buyer', 'active' => true, 'version' => 0]),
                new Type(['id' => 2, 'name' => 'Seller', 'description' => 'Seller', 'active' => true, 'version' => 0]),
                new Type(['id' => 3, 'name' => 'Trader', 'description' => 'Trader', 'active' => true, 'version' => 0]),
                new Type(['id' => 4, 'name' => 'Metal Agent', 'description' => 'Metal Agent', 'active' => true, 'version' => 0]),
                new Type(['id' => 5, 'name' => 'Galvanizer', 'description' => 'Galvanizer', 'active' => true, 'version' => 0]),
                new Type(['id' => 6, 'name' => 'Recycler', 'description' => 'Recycler', 'active' => true, 'version' => 0]),
                new Type(['id' => 7, 'name' => 'Construction', 'description' => 'Construction', 'active' => true, 'version' => 0]),
                new Type(['id' => 8, 'name' => 'Shipping Agent', 'description' => 'Shipping Agent', 'active' => true, 'version' => 0]),
                new Type(['id' => 9, 'name' => 'Miscellaneous', 'description' => 'Miscellaneous', 'active' => true, 'version' => 0]),
                new Type(['id' => 10, 'name' => 'Chemical Lab Analysis', 'description' => 'Chemical Lab Analysis', 'active' => true, 'version' => 0]),
                new Type(['id' => 11, 'name' => 'Custom Broker', 'description' => 'Custom Broker', 'active' => true, 'version' => 0]),
            ]);

            if (!empty($search)) {
                $searchLower = strtolower($search);
                $defaultTypes = $defaultTypes->filter(function ($t) use ($searchLower) {
                    return str_contains(strtolower($t->description ?? $t->name ?? ''), $searchLower);
                });
            }

            $defaultTypes = $dir === 'desc'
                ? $defaultTypes->sortByDesc($sort === 'description' ? 'description' : 'id')
                : $defaultTypes->sortBy($sort === 'description' ? 'description' : 'id');

            $page = (int) $request->input('page', 1);
            $companyTypes = new LengthAwarePaginator(
                $defaultTypes->forPage($page, $perPage)->values(),
                $defaultTypes->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return view('settings.company-types.index', compact('companyTypes', 'sort', 'dir'));
    }

    public function createCompanyType()
    {
        return view('settings.company-types.create', ['type' => null]);
    }

    public function showCompanyType($id)
    {
        $this->ensureTypesTable();

        $type = null;
        if (Schema::hasTable('types')) {
            $type = Type::find($id);
        }

        if (!$type) {
            $type = new Type([
                'id' => (int) $id,
                'name' => 'Type #' . $id,
                'description' => 'Type #' . $id,
                'active' => true,
            ]);
        }

        return view('settings.company-types.create', compact('type'));
    }

    public function storeCompanyType(Request $request)
    {
        if (!$request->filled('name') && $request->filled('description')) {
            $request->merge(['name' => $request->input('description')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'name.required' => 'You must enter a company type name',
            'name.min' => 'The company type name must be at least 2 characters',
            'name.regex' => 'The company type name must contain only letters (no numbers)',
        ]);
        $name = $validated['name'];

        $this->ensureTypesTable();

        if (Schema::hasTable('types')) {
            $data = ['version' => 0];
            if (Schema::hasColumn('types', 'description')) {
                $data['description'] = $name;
            }
            if (Schema::hasColumn('types', 'name')) {
                $data['name'] = $name;
            }
            if (Schema::hasColumn('types', 'active')) {
                $data['active'] = 1;
            }

            Type::create($data);
        }

        return redirect()->route('settings.companyTypes')->with('success', 'CompanyType data have been saved');
    }

    public function updateCompanyType(Request $request, $id)
    {
        if (!$request->filled('name') && $request->filled('description')) {
            $request->merge(['name' => $request->input('description')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'name.required' => 'You must enter a company type name',
            'name.min' => 'The company type name must be at least 2 characters',
            'name.regex' => 'The company type name must contain only letters (no numbers)',
        ]);
        $name = $validated['name'];

        $this->ensureTypesTable();

        if (Schema::hasTable('types')) {
            $type = Type::findOrFail($id);
            $data = [];
            if (Schema::hasColumn('types', 'description')) {
                $data['description'] = $name;
            }
            if (Schema::hasColumn('types', 'name')) {
                $data['name'] = $name;
            }
            $type->update($data);
        }

        return redirect()->route('settings.companyTypes')->with('success', 'CompanyType data have been saved');
    }

    public function destroyCompanyType($id)
    {
        $this->ensureTypesTable();

        if (Schema::hasTable('types')) {
            $type = Type::find($id);
            if ($type) {
                $type->delete();
            }
        }

        return redirect()->route('settings.companyTypes')->with('success', 'CompanyType data have been removed');
    }

    // ==========================================
    // CreditDebitTypes
    // ==========================================

    public function creditDebitTypes(Request $request)
    {
        $query = CreditDebitType::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where('description', 'like', "%{$search}%");
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'description' => 'description',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $items = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.credit-debit-types.index', compact('items', 'sort', 'dir'));
    }

    public function createCreditDebitType()
    {
        return view('settings.credit-debit-types.create', ['type' => null]);
    }

    public function showCreditDebitType($id)
    {
        $type = CreditDebitType::findOrFail($id);

        return view('settings.credit-debit-types.create', compact('type'));
    }

    public function storeCreditDebitType(Request $request)
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers)',
        ]);
        $data['active'] = 1;
        $data['version'] = 0;

        CreditDebitType::create($data);

        return redirect()->route('settings.creditDebitTypes')->with('success', 'Credit/Debit type data have been saved');
    }

    public function updateCreditDebitType(Request $request, $id)
    {
        $type = CreditDebitType::findOrFail($id);

        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers)',
        ]);

        $type->update($data);

        return redirect()->route('settings.creditDebitTypes')->with('success', 'Credit/Debit type data have been saved');
    }

    public function destroyCreditDebitType($id)
    {
        $type = CreditDebitType::findOrFail($id);
        $type->delete();

        return redirect()->route('settings.creditDebitTypes')->with('success', 'Credit/Debit type data have been removed');
    }

    // ==========================================
    // Currencies
    // ==========================================

    public function currencies(Request $request)
    {
        $query = Currency::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'name' => 'name',
            'description' => 'description',
            'symbol' => 'symbol',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $currencies = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.currencies.index', ['items' => $currencies, 'currencies' => $currencies, 'sort' => $sort, 'dir' => $dir]);
    }

    public function createCurrency()
    {
        return view('settings.currencies.create', ['currency' => null]);
    }

    public function showCurrency($id)
    {
        $currency = Currency::findOrFail($id);

        return view('settings.currencies.create', compact('currency'));
    }

    public function storeCurrency(Request $request)
    {
        $code = trim((string) ($request->input('description') ?? $request->input('abbreviation') ?? $request->input('code') ?? ''));
        $request->merge(['description' => $code]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-\'.()]+$/'],
            'description' => ['required', 'string', 'min:2', 'max:20', 'regex:/^[A-Za-z]+$/'],
            'symbol' => ['required', 'string', 'max:20', 'regex:/^[^0-9]+$/'],
            'encode_html_symbol' => 'required|string|max:50',
        ], [
            'name.required' => 'You must enter a currency name',
            'name.min' => 'The currency name must be at least 2 characters',
            'name.regex' => 'The currency name must contain only letters (no numbers)',
            'description.required' => 'You must enter a currency description',
            'description.min' => 'The currency description must be at least 2 characters',
            'description.regex' => 'The currency description must contain only letters (no numbers)',
            'symbol.required' => 'You must enter a currency symbol',
            'symbol.regex' => 'The currency symbol must not contain numbers',
            'encode_html_symbol.required' => 'You must enter an HTML encode symbol',
        ]);

        Currency::create([
            'name' => $data['name'],
            'description' => $data['description'],
            'symbol' => $data['symbol'],
            'encode_html_symbol' => $data['encode_html_symbol'] ?? $request->input('htmlEncodeSymbol') ?? $data['symbol'],
            'active' => 1,
        ]);

        return redirect()->route('settings.currencies')->with('success', 'Currency data have been saved');
    }

    public function updateCurrency(Request $request, $id)
    {
        $currency = Currency::findOrFail($id);

        $code = trim((string) ($request->input('description') ?? $request->input('abbreviation') ?? $request->input('code') ?? ''));
        $request->merge(['description' => $code]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s\-\'.()]+$/'],
            'description' => ['required', 'string', 'min:2', 'max:20', 'regex:/^[A-Za-z]+$/'],
            'symbol' => ['required', 'string', 'max:20', 'regex:/^[^0-9]+$/'],
            'encode_html_symbol' => 'required|string|max:50',
        ], [
            'name.required' => 'You must enter a currency name',
            'name.min' => 'The currency name must be at least 2 characters',
            'name.regex' => 'The currency name must contain only letters (no numbers)',
            'description.required' => 'You must enter a currency description',
            'description.min' => 'The currency description must be at least 2 characters',
            'description.regex' => 'The currency description must contain only letters (no numbers)',
            'symbol.required' => 'You must enter a currency symbol',
            'symbol.regex' => 'The currency symbol must not contain numbers',
            'encode_html_symbol.required' => 'You must enter an HTML encode symbol',
        ]);

        $currency->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'symbol' => $data['symbol'],
            'encode_html_symbol' => $data['encode_html_symbol'] ?? $request->input('htmlEncodeSymbol') ?? $data['symbol'],
        ]);

        return redirect()->route('settings.currencies')->with('success', 'Currency data have been saved');
    }

    public function destroyCurrency($id)
    {
        $currency = Currency::findOrFail($id);
        $currency->delete();

        return redirect()->route('settings.currencies')->with('success', 'Currency data have been removed');
    }

    // ==========================================
    // Departments
    // ==========================================

    public function departments(Request $request)
    {
        $query = Department::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where('description', 'like', "%{$search}%");
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'description' => 'description',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $departments = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.departments.index', ['items' => $departments, 'departments' => $departments, 'sort' => $sort, 'dir' => $dir]);
    }

    public function createDepartment()
    {
        return view('settings.departments.create', ['department' => null]);
    }

    public function showDepartment($id)
    {
        $department = Department::findOrFail($id);

        return view('settings.departments.create', compact('department'));
    }

    public function storeDepartment(Request $request)
    {
        if (!$request->filled('description') && $request->filled('name')) {
            $request->merge(['description' => $request->input('name')]);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a department description',
            'description.min' => 'The department description must be at least 2 characters',
            'description.regex' => 'The department description must contain only letters (no numbers or special characters)',
        ]);

        Department::create([
            'description' => $validated['description'],
            'active' => 1,
        ]);

        return redirect()->route('settings.departments')->with('success', 'Department data have been saved');
    }

    public function updateDepartment(Request $request, $id)
    {
        $department = Department::findOrFail($id);
        if (!$request->filled('description') && $request->filled('name')) {
            $request->merge(['description' => $request->input('name')]);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a department description',
            'description.min' => 'The department description must be at least 2 characters',
            'description.regex' => 'The department description must contain only letters (no numbers or special characters)',
        ]);

        $department->update([
            'description' => $validated['description'],
        ]);

        return redirect()->route('settings.departments')->with('success', 'Department data have been saved');
    }

    public function destroyDepartment($id)
    {
        $department = Department::findOrFail($id);
        $department->delete();

        return redirect()->route('settings.departments')->with('success', 'Department data have been removed');
    }

    // ==========================================
    // PackTypes
    // ==========================================

    public function packTypes(Request $request)
    {
        $query = PackType::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where('description', 'like', "%{$search}%");
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'description' => 'description',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $packTypes = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.pack-types.index', ['items' => $packTypes, 'packTypes' => $packTypes, 'sort' => $sort, 'dir' => $dir]);
    }

    public function createPackType()
    {
        return view('settings.pack-types.create', ['packType' => null]);
    }

    public function showPackType($id)
    {
        $packType = PackType::findOrFail($id);

        return view('settings.pack-types.create', compact('packType'));
    }

    public function storePackType(Request $request)
    {
        if (!$request->filled('description') && $request->filled('name')) {
            $request->merge(['description' => $request->input('name')]);
        }

        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);
        $data['active'] = 1;
        $data['version'] = 0;

        PackType::create($data);

        return redirect()->route('settings.packTypes')->with('success', 'Pack type data have been saved');
    }

    public function updatePackType(Request $request, $id)
    {
        $packType = PackType::findOrFail($id);
        if (!$request->filled('description') && $request->filled('name')) {
            $request->merge(['description' => $request->input('name')]);
        }

        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);

        $packType->update($data);

        return redirect()->route('settings.packTypes')->with('success', 'Pack type data have been saved');
    }

    public function destroyPackType($id)
    {
        $packType = PackType::findOrFail($id);
        $packType->delete();

        return redirect()->route('settings.packTypes')->with('success', 'Pack type data have been removed');
    }

    // ==========================================
    // PaymentTypes (Screenshots 1, 2, 3)
    // ==========================================

    public function paymentTypes(Request $request)
    {
        $query = PaymentType::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where('description', 'like', "%{$search}%");
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'description' => 'description',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $paymentTypes = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.payment-types.index', ['items' => $paymentTypes, 'paymentTypes' => $paymentTypes, 'sort' => $sort, 'dir' => $dir]);
    }

    public function createPaymentType()
    {
        return view('settings.payment-types.create', ['paymentType' => null]);
    }

    public function showPaymentType($id)
    {
        $paymentType = PaymentType::findOrFail($id);

        return view('settings.payment-types.create', compact('paymentType'));
    }

    public function storePaymentType(Request $request)
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);
        $data['active'] = 1;
        $data['version'] = 0;

        PaymentType::create($data);

        return redirect()->route('settings.paymentTypes')->with('success', 'Payment type data have been saved');
    }

    public function updatePaymentType(Request $request, $id)
    {
        $paymentType = PaymentType::findOrFail($id);
        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);

        $paymentType->update($data);

        return redirect()->route('settings.paymentTypes')->with('success', 'Payment type data have been saved');
    }

    public function destroyPaymentType($id)
    {
        $paymentType = PaymentType::findOrFail($id);
        $paymentType->delete();

        return redirect()->route('settings.paymentTypes')->with('success', 'Payment type data have been removed');
    }

    // ==========================================
    // PaymentTermsTypes (Screenshots 4 & 5)
    // ==========================================

    public function paymentTerms(Request $request)
    {
        $query = PaymentTermsType::query();

        $search = $request->input('search') ?? $request->input('q');
        if (!empty($search)) {
            $query->where('description', 'like', "%{$search}%");
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'description' => 'description',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $paymentTerms = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('settings.payment-terms.index', ['items' => $paymentTerms, 'paymentTerms' => $paymentTerms, 'sort' => $sort, 'dir' => $dir]);
    }

    public function createPaymentTerm()
    {
        return view('settings.payment-terms.create', ['paymentTerm' => null]);
    }

    public function showPaymentTerm($id)
    {
        $paymentTerm = PaymentTermsType::findOrFail($id);

        return view('settings.payment-terms.create', compact('paymentTerm'));
    }

    public function storePaymentTerm(Request $request)
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);
        $data['active'] = 1;
        $data['version'] = 0;

        PaymentTermsType::create($data);

        return redirect()->route('settings.paymentTerms')->with('success', 'Payment terms data have been saved');
    }

    public function updatePaymentTerm(Request $request, $id)
    {
        $paymentTerm = PaymentTermsType::findOrFail($id);
        $data = $request->validate([
            'description' => ['required', 'string', 'min:2', 'max:191', 'regex:/^[A-Za-z\s]+$/'],
        ], [
            'description.required' => 'You must enter a description',
            'description.min' => 'The payment type description must be at least 2 characters',
            'description.regex' => 'The description must contain only letters (no numbers or special characters)',
        ]);

        $paymentTerm->update($data);

        return redirect()->route('settings.paymentTerms')->with('success', 'Payment terms data have been saved');
    }

    public function destroyPaymentTerm($id)
    {
        $paymentTerm = PaymentTermsType::findOrFail($id);
        $paymentTerm->delete();

        return redirect()->route('settings.paymentTerms')->with('success', 'Payment terms data have been removed');
    }

    public function bulkDestroy(Request $request, string $resource)
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        $map = [
            'countries' => [Country::class, 'settings.countries', 'Countries'],
            'company-types' => [Type::class, 'settings.companyTypes', 'Company types'],
            'credit-debit-types' => [CreditDebitType::class, 'settings.creditDebitTypes', 'Credit/Debit types'],
            'currencies' => [Currency::class, 'settings.currencies', 'Currencies'],
            'departments' => [Department::class, 'settings.departments', 'Departments'],
            'pack-types' => [PackType::class, 'settings.packTypes', 'Pack types'],
            'payment-types' => [PaymentType::class, 'settings.paymentTypes', 'Payment types'],
            'payment-terms' => [PaymentTermsType::class, 'settings.paymentTerms', 'Payment terms'],
        ];

        if (!isset($map[$resource])) {
            abort(404);
        }

        [$modelClass, $routeName, $label] = $map[$resource];
        $deleted = 0;
        $deactivated = 0;
        foreach ($ids as $id) {
            $item = $modelClass::find($id);
            if (!$item) {
                continue;
            }
            try {
                $item->delete();
                $deleted++;
            } catch (\Illuminate\Database\QueryException $e) {
                if (Schema::hasColumn($item->getTable(), 'active')) {
                    $item->update(['active' => 0]);
                    $deactivated++;
                }
            }
        }

        $msg = "Selected {$label} have been removed";
        if ($deactivated > 0 && $deleted === 0) {
            $msg = "{$label} in use were deactivated instead of deleted";
        } elseif ($deactivated > 0) {
            $msg = "{$deleted} removed; {$deactivated} in use were deactivated";
        }

        return redirect()->route($routeName)->with('success', $msg);
    }
}
