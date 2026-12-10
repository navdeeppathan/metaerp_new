<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Company;
use App\Models\Contact;
use Illuminate\Http\Request;
use Carbon\Carbon;

class WebSearchController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'OPEN');
        $type = $request->input('type', 'ALL');

        // Allow dates to be optional so contracts across all periods (e.g. historical closed/cancelled) can be found
        $fromDateRaw = $request->input('from_date', $request->input('startDate', ''));
        $toDateRaw = $request->input('to_date', $request->input('endDate', ''));

        $fromDate = null;
        $toDate = null;

        if (!empty($fromDateRaw)) {
            try {
                $fromDate = Carbon::createFromFormat('d/m/Y', trim($fromDateRaw))->startOfDay();
            } catch (\Throwable $e) {
                try {
                    $fromDate = Carbon::parse($fromDateRaw)->startOfDay();
                } catch (\Throwable $e2) {}
            }
        }

        if (!empty($toDateRaw)) {
            try {
                $toDate = Carbon::createFromFormat('d/m/Y', trim($toDateRaw))->endOfDay();
            } catch (\Throwable $e) {
                try {
                    $toDate = Carbon::parse($toDateRaw)->endOfDay();
                } catch (\Throwable $e2) {}
            }
        }

        $query = Contract::with([
            'stage',
            'purchase.contact',
            'purchase.metaCompany',
            'sale.contact',
            'sale.metaCompany'
        ]);

        if ($request->filled('q') || $request->filled('search')) {
            $searchTerm = trim((string) $request->input('q', $request->input('search')));
            $query->where(function($sub) use ($searchTerm) {
                $sub->where('order_code', 'like', "%{$searchTerm}%")
                    ->orWhere('customer_purchase_order', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhere('proforma_invoice_number_formatted', 'like', "%{$searchTerm}%")
                    ->orWhere('commercial_invoice_number_formatted', 'like', "%{$searchTerm}%")
                    ->orWhereHas('purchase.contact', fn($c) => $c->where('name', 'like', "%{$searchTerm}%"))
                    ->orWhereHas('sale.contact', fn($c) => $c->where('name', 'like', "%{$searchTerm}%"))
                    ->orWhereHas('purchase.metaCompany', fn($c) => $c->where('name', 'like', "%{$searchTerm}%"))
                    ->orWhereHas('sale.metaCompany', fn($c) => $c->where('name', 'like', "%{$searchTerm}%"));
            });
        }

        if ($status && strtoupper($status) !== 'ALL') {
            $st = strtoupper($status);
            if ($st === 'CLOSED') {
                $query->whereIn('status', ['CLOSED', 'STORED']);
            } elseif ($st === 'CANCELLED') {
                $query->where('status', 'CANCELLED');
            } elseif ($st === 'OPEN') {
                $query->where(function($sq) {
                    $sq->whereIn('status', ['OPEN', 'ACTIVE'])->orWhereNull('status');
                });
            } else {
                $query->where('status', $st);
            }
        }

        if ($type && strtoupper($type) !== 'ALL') {
            $query->where('type', strtoupper($type));
        }

        if ($fromDate) {
            $query->where('due_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('due_date', '<=', $toDate);
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'order_code' => 'order_code',
            'status' => 'status',
            'type' => 'type',
            'due_date' => 'due_date',
            'purchase' => 'purchase',
            'sale' => 'sale',
            'close_date' => 'close_date',
            'cancellation_date' => 'cancellation_date',
        ];
        $sort = $request->input('sort', 'due_date');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'due_date';
        }
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sort === 'purchase') {
            $query->orderBy(
                \App\Models\Deal::select('contacts.name')
                    ->join('contacts', 'contacts.id', '=', 'deal.contact_id')
                    ->whereColumn('deal.id', 'contracts.purchase_id')
                    ->limit(1),
                $dir
            );
        } elseif ($sort === 'sale') {
            $query->orderBy(
                \App\Models\Deal::select('contacts.name')
                    ->join('contacts', 'contacts.id', '=', 'deal.contact_id')
                    ->whereColumn('deal.id', 'contracts.sale_id')
                    ->limit(1),
                $dir
            );
        } else {
            $query->orderBy($allowedSorts[$sort], $dir);
        }

        $contracts = $query->paginate($perPage)->withQueryString();
        $companies = Company::where('active', true)->get();
        $contacts = Contact::where('active', true)->get();

        return view('contracts.search', compact(
            'contracts', 'companies', 'contacts', 'status', 'type',
            'fromDateRaw', 'toDateRaw', 'perPage', 'sort', 'dir'
        ));
    }
}
