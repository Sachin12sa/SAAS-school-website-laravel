<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\InventoryCategory;
use App\Models\InventoryIssue;
use App\Models\InventoryProduct;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseRequest;
use App\Models\InventorySale;
use App\Models\InventoryStore;
use App\Models\InventorySupplier;
use App\Models\InventoryUnit;
use App\Models\FinanceApprovalRequest;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function dashboard()
    {
        $start = now()->subMonthsNoOverflow(5)->startOfMonth();
        $months = collect(range(0, 5))->map(fn ($i) => $start->copy()->addMonthsNoOverflow($i));
        $salesForChart = InventorySale::whereDate('sale_date', '>=', $start)->get(['net_payable', 'sale_date']);
        $purchasesForChart = InventoryPurchase::whereDate('purchase_date', '>=', $start)->get(['net_payable', 'purchase_date']);

        $summary = [
            'products' => InventoryProduct::count(),
            'categories' => InventoryCategory::count(),
            'suppliers' => InventorySupplier::count(),
            'stores' => InventoryStore::count(),
            'stockValue' => InventoryProduct::selectRaw('COALESCE(SUM(stock_qty * purchase_price),0) as total')->value('total'),
            'sales' => InventorySale::sum('net_payable'),
            'purchases' => InventoryPurchase::sum('net_payable'),
            'saleDue' => InventorySale::sum('due_amount'),
            'purchaseDue' => InventoryPurchase::sum('due_amount'),
            'issued' => InventoryIssue::count(),
        ];
        $lowStock = InventoryProduct::with('category')->where('stock_qty', '<=', 5)->orderBy('stock_qty')->limit(8)->get();
        $recentSales = InventorySale::with(['saleTo', 'designation'])->latest('sale_date')->latest('id')->limit(8)->get();
        $recentPurchases = InventoryPurchase::with(['supplier', 'store'])->latest('purchase_date')->latest('id')->limit(6)->get();
        $topProducts = InventoryProduct::with('category')->orderByDesc('stock_qty')->limit(8)->get();
        $stockByCategory = InventoryProduct::select('inventory_category_id', DB::raw('SUM(stock_qty * purchase_price) as value'))
            ->with('category:id,name')
            ->groupBy('inventory_category_id')
            ->orderByDesc('value')
            ->limit(8)
            ->get();

        $monthly = [
            'labels' => $months->map(fn ($date) => $date->format('M Y'))->values(),
            'sales' => $months->map(fn ($date) => (float) $salesForChart
                ->filter(fn ($row) => $row->sale_date?->format('Y-m') === $date->format('Y-m'))
                ->sum('net_payable'))->values(),
            'purchases' => $months->map(fn ($date) => (float) $purchasesForChart
                ->filter(fn ($row) => $row->purchase_date?->format('Y-m') === $date->format('Y-m'))
                ->sum('net_payable'))->values(),
        ];

        $paymentStatus = [
            'labels' => ['Paid', 'Partial', 'Due'],
            'sales' => [
                InventorySale::where('payment_status', 'paid')->count(),
                InventorySale::where('payment_status', 'partial')->count(),
                InventorySale::where('payment_status', 'due')->count(),
            ],
            'purchases' => [
                InventoryPurchase::where('payment_status', 'paid')->count(),
                InventoryPurchase::where('payment_status', 'partial')->count(),
                InventoryPurchase::where('payment_status', 'due')->count(),
            ],
        ];

        return view('tenant.sms.admin.inventory.dashboard', compact(
            'summary',
            'lowStock',
            'recentSales',
            'recentPurchases',
            'topProducts',
            'stockByCategory',
            'monthly',
            'paymentStatus'
        ));
    }

    public function categories()
    {
        $records = InventoryCategory::orderBy('name')->paginate(20);
        return view('tenant.sms.admin.inventory.categories', compact('records'));
    }

    public function storeCategory(Request $request)
    {
        InventoryCategory::create($request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('inventory_categories', 'name')->where('tenant_id', tenant('id'))],
        ]));
        return back()->with('success', 'Category saved.');
    }

    public function destroyCategory(InventoryCategory $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'This category has products and cannot be deleted.');
        }
        $category->delete();
        return back()->with('success', 'Category deleted.');
    }

    public function units()
    {
        $records = InventoryUnit::orderBy('name')->paginate(20);
        return view('tenant.sms.admin.inventory.units', compact('records'));
    }

    public function storeUnit(Request $request)
    {
        InventoryUnit::create($request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('inventory_units', 'name')->where('tenant_id', tenant('id'))],
        ]));
        return back()->with('success', 'Unit saved.');
    }

    public function destroyUnit(InventoryUnit $unit)
    {
        $unit->delete();
        return back()->with('success', 'Unit deleted.');
    }

    public function stores()
    {
        $records = InventoryStore::orderBy('name')->paginate(20);
        return view('tenant.sms.admin.inventory.stores', compact('records'));
    }

    public function storeStore(Request $request)
    {
        InventoryStore::create($request->validate([
            'name' => 'required|string|max:150',
            'code' => ['nullable', 'string', 'max:80', Rule::unique('inventory_stores', 'code')->where('tenant_id', tenant('id'))],
            'mobile_no' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:250',
            'description' => 'nullable|string|max:1000',
        ]));
        return back()->with('success', 'Store saved.');
    }

    public function destroyStore(InventoryStore $store)
    {
        $store->delete();
        return back()->with('success', 'Store deleted.');
    }

    public function suppliers()
    {
        $records = InventorySupplier::orderBy('name')->paginate(20);
        return view('tenant.sms.admin.inventory.suppliers', compact('records'));
    }

    public function storeSupplier(Request $request)
    {
        InventorySupplier::create($request->validate([
            'name' => 'required|string|max:150',
            'contact_number' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'company_name' => 'nullable|string|max:150',
            'product_list' => 'nullable|string|max:1000',
            'address' => 'nullable|string|max:1000',
        ]));
        return back()->with('success', 'Supplier saved.');
    }

    public function destroySupplier(InventorySupplier $supplier)
    {
        $supplier->delete();
        return back()->with('success', 'Supplier deleted.');
    }

    public function products()
    {
        $productRecords = InventoryProduct::with(['category', 'purchaseUnit', 'saleUnit'])->latest('id')->paginate(25);
        return view('tenant.sms.admin.inventory.products', $this->catalogData() + compact('productRecords'));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => ['required', 'string', 'max:80', Rule::unique('inventory_products', 'code')->where('tenant_id', tenant('id'))],
            'inventory_category_id' => ['required', Rule::exists('inventory_categories', 'id')->where('tenant_id', tenant('id'))],
            'purchase_unit_id' => ['nullable', Rule::exists('inventory_units', 'id')->where('tenant_id', tenant('id'))],
            'sale_unit_id' => ['nullable', Rule::exists('inventory_units', 'id')->where('tenant_id', tenant('id'))],
            'unit_ratio' => 'nullable|numeric|min:0.0001',
            'purchase_price' => 'nullable|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $data['purchase_price'] = $data['purchase_price'] ?? 0;
        $data['sale_price']     = $data['sale_price'] ?? 0;

        InventoryProduct::create($data);
        return back()->with('success', 'Product saved.');
    }

    public function destroyProduct(InventoryProduct $product)
    {
        $product->delete();
        return back()->with('success', 'Product deleted.');
    }

    public function purchases()
    {
        $requests = InventoryPurchaseRequest::with(['supplier', 'store', 'requester', 'items.product', 'financeApproval'])
            ->latest()
            ->paginate(15, ['*'], 'requests_page');
        $approvedRequests = InventoryPurchaseRequest::with(['supplier', 'store', 'items.product', 'financeApproval'])
            ->where('status', 'approved')
            ->latest('approved_at')
            ->get();
        $purchases = InventoryPurchase::with(['supplier', 'store', 'officeAccount', 'request'])
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15, ['*'], 'purchases_page');

        return view('tenant.sms.admin.inventory.purchases', $this->catalogData() + $this->accountingData('expense') + compact('requests', 'approvedRequests', 'purchases'));
    }

    public function storePurchaseRequest(Request $request)
    {
        $data = $request->validate([
            'inventory_supplier_id' => ['nullable', Rule::exists('inventory_suppliers', 'id')->where('tenant_id', tenant('id'))],
            'inventory_store_id' => ['nullable', Rule::exists('inventory_stores', 'id')->where('tenant_id', tenant('id'))],
            'needed_by' => 'required|date',
            'urgency' => 'required|in:normal,urgent',
            'reason' => 'required|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.inventory_product_id' => ['required', Rule::exists('inventory_products', 'id')->where('tenant_id', tenant('id'))],
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.estimated_unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($data) {
            $purchaseRequest = InventoryPurchaseRequest::create([
                'inventory_supplier_id' => $data['inventory_supplier_id'],
                'inventory_store_id' => $data['inventory_store_id'] ?? null,
                'needed_by' => $data['needed_by'],
                'urgency' => $data['urgency'],
                'reason' => $data['reason'],
                'estimated_amount' => collect($data['items'])->sum(fn ($item) => (float) $item['quantity'] * (float) $item['estimated_unit_price']),
                'requested_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                $purchaseRequest->items()->create($item);
            }

            FinanceApprovalRequest::create([
                'request_type' => 'inventory_purchase_request',
                'source_type' => InventoryPurchaseRequest::class,
                'source_id' => $purchaseRequest->id,
                'title' => 'Inventory purchase request #'.$purchaseRequest->id,
                'amount' => $purchaseRequest->estimated_amount,
                'requested_by' => auth()->id(),
                'metadata' => [
                    'urgency' => $purchaseRequest->urgency,
                    'needed_by' => $purchaseRequest->needed_by?->toDateString(),
                ],
            ]);
        });

        return back()->with('success', 'Purchase request submitted for finance approval.');
    }

    public function receivePurchase(Request $request, InventoryPurchaseRequest $purchaseRequest)
    {
        abort_unless($purchaseRequest->status === 'approved', 422, 'Finance must approve this request before a bill can be recorded.');

        $data = $request->validate($this->billRules('purchase') + [
            'inventory_supplier_id' => ['required', Rule::exists('inventory_suppliers', 'id')->where('tenant_id', tenant('id'))],
            'inventory_store_id' => ['nullable', Rule::exists('inventory_stores', 'id')->where('tenant_id', tenant('id'))],
            'purchase_date' => 'required|date',
        ]);

        $finalAmount = collect($this->normalizedItems($data))->sum('total_price');
        abort_if($finalAmount > (float) $purchaseRequest->approved_amount, 422, 'Final bill exceeds the approved amount. Send it back for additional finance approval first.');

        DB::transaction(function () use ($purchaseRequest, $data) {
            $approval = $purchaseRequest->financeApproval;
            $items = $this->normalizedItems($data);
            $purchase = InventoryPurchase::create($this->billPayload($data, 'purchase') + [
                'inventory_purchase_request_id' => $purchaseRequest->id,
                'inventory_supplier_id' => $data['inventory_supplier_id'],
                'inventory_store_id' => $data['inventory_store_id'] ?? null,
                'office_account_id' => $approval?->office_account_id,
                'purchase_status' => 'received',
                'purchase_date' => $data['purchase_date'],
                'paid_amount' => collect($items)->sum('total_price'),
                'due_amount' => 0,
                'payment_status' => 'paid',
                'pay_via' => $approval?->metadata['payment_method'] ?? ($data['pay_via'] ?? 'Cash'),
            ]);

            foreach ($items as $item) {
                $purchase->items()->create($item);
                InventoryProduct::whereKey($item['inventory_product_id'])->increment('stock_qty', $item['quantity']);
            }

            $this->recordOfficeTransaction('expense', $purchase->net_payable, $approval?->office_account_id, 'Inventory Purchase', $purchase->bill_no, $purchase->purchase_date, $purchase->pay_via, $purchase->remarks);
            $purchaseRequest->update(['status' => 'purchased']);
        });

        return back()->with('success', 'Final bill recorded, stock updated, and expense posted to Office Accounting.');
    }

    public function sales()
    {
        $sales = InventorySale::with(['designation', 'saleTo', 'officeAccount'])->latest('sale_date')->latest('id')->paginate(25);
        return view('tenant.sms.admin.inventory.sales', $this->catalogData() + $this->peopleData() + $this->accountingData('income') + compact('sales'));
    }

    public function storeSale(Request $request)
    {
        $data = $request->validate($this->billRules('sale') + [
            'designation_id' => ['required', Rule::exists('designations', 'id')->where('tenant_id', tenant('id'))],
            'sale_to_user_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))],
            'sale_date' => 'required|date',
        ]);
        $this->requireAccountWhenPaid($data);

        DB::transaction(function () use ($data) {
            foreach ($this->normalizedItems($data) as $item) {
                $product = InventoryProduct::lockForUpdate()->findOrFail($item['inventory_product_id']);
                if ((float) $product->stock_qty < (float) $item['quantity']) {
                    throw ValidationException::withMessages(['items' => "{$product->name} does not have enough stock."]);
                }
            }

            $sale = InventorySale::create($this->billPayload($data, 'sale') + [
                'designation_id' => $data['designation_id'],
                'sale_to_user_id' => $data['sale_to_user_id'],
                'sale_date' => $data['sale_date'],
            ]);

            foreach ($this->normalizedItems($data) as $item) {
                $sale->items()->create($item);
                InventoryProduct::whereKey($item['inventory_product_id'])->decrement('stock_qty', $item['quantity']);
            }

            $this->recordOfficeTransaction('deposit', $sale->paid_amount, $sale->office_account_id, 'Inventory Sales', $sale->bill_no, $sale->sale_date, $sale->pay_via, $sale->remarks);
        });

        return back()->with('success', 'Sale bill saved, stock reduced, and income recorded.');
    }

    public function issues()
    {
        $issues = InventoryIssue::with(['designation', 'issueTo', 'issuer'])->latest('issue_date')->latest('id')->paginate(25);
        return view('tenant.sms.admin.inventory.issues', $this->catalogData() + $this->peopleData() + compact('issues'));
    }

    public function storeIssue(Request $request)
    {
        $data = $request->validate([
            'designation_id' => ['required', Rule::exists('designations', 'id')->where('tenant_id', tenant('id'))],
            'issue_to_user_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))],
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'remarks' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.inventory_category_id' => ['nullable', Rule::exists('inventory_categories', 'id')->where('tenant_id', tenant('id'))],
            'items.*.inventory_product_id' => ['required', Rule::exists('inventory_products', 'id')->where('tenant_id', tenant('id'))],
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['items'] as $item) {
                $product = InventoryProduct::lockForUpdate()->findOrFail($item['inventory_product_id']);
                if ((float) $product->stock_qty < (float) $item['quantity']) {
                    throw ValidationException::withMessages(['items' => "{$product->name} does not have enough stock."]);
                }
            }

            $issue = InventoryIssue::create([
                'designation_id' => $data['designation_id'],
                'issue_to_user_id' => $data['issue_to_user_id'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'issued_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                $issue->items()->create($item);
                InventoryProduct::whereKey($item['inventory_product_id'])->decrement('stock_qty', $item['quantity']);
            }
        });

        return back()->with('success', 'Issue saved and stock reduced.');
    }

    public function usersByDesignation(Request $request)
    {
        $request->validate(['designation_id' => ['required', Rule::exists('designations', 'id')->where('tenant_id', tenant('id'))]]);

        return User::where('designation_id', $request->designation_id)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'email'])
            ->map(fn (User $user) => ['id' => $user->id, 'name' => trim($user->name.' '.$user->last_name), 'email' => $user->email])
            ->values();
    }

    public function productsByCategory(Request $request)
    {
        $request->validate(['category_id' => ['required', Rule::exists('inventory_categories', 'id')->where('tenant_id', tenant('id'))]]);

        return InventoryProduct::where('inventory_category_id', $request->category_id)
            ->orderBy('name')
            ->get(['id', 'name', 'sale_price', 'purchase_price', 'stock_qty'])
            ->values();
    }

    private function catalogData(): array
    {
        return [
            'categories' => InventoryCategory::orderBy('name')->get(),
            'units' => InventoryUnit::orderBy('name')->get(),
            'stores' => InventoryStore::orderBy('name')->get(),
            'suppliers' => InventorySupplier::orderBy('name')->get(),
            'products' => InventoryProduct::with('category')->orderBy('name')->get(),
        ];
    }

    private function peopleData(): array
    {
        return ['designations' => Designation::orderBy('name')->get()];
    }

    private function accountingData(string $headType): array
    {
        return [
            'accounts' => OfficeAccount::where('status', true)->orderBy('account_name')->get(),
            'payMethods' => ['Cash', 'Cheque', 'Bank Transfer', 'Card', 'Online Wallet'],
            'accountingHeadType' => $headType,
        ];
    }

    private function billRules(string $type): array
    {
        return [
            'bill_no' => ['required', 'string', 'max:80', Rule::unique("inventory_{$type}s", 'bill_no')->where('tenant_id', tenant('id'))],
            'office_account_id' => ['nullable', Rule::exists('office_accounts', 'id')->where('tenant_id', tenant('id'))],
            'pay_via' => 'nullable|string|max:80',
            'paid_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.inventory_category_id' => ['nullable', Rule::exists('inventory_categories', 'id')->where('tenant_id', tenant('id'))],
            'items.*.inventory_product_id' => ['required', Rule::exists('inventory_products', 'id')->where('tenant_id', tenant('id'))],
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.discount' => 'nullable|numeric|min:0',
        ];
    }

    private function billPayload(array $data, string $type): array
    {
        $items = $this->normalizedItems($data);
        $net = collect($items)->sum('total_price');
        $paid = min((float) ($data['paid_amount'] ?? 0), $net);
        $due = max($net - $paid, 0);

        return [
            'bill_no' => $data['bill_no'],
            'office_account_id' => $paid > 0 ? ($data['office_account_id'] ?? null) : null,
            'payment_status' => $paid <= 0 ? 'unpaid' : ($due > 0 ? 'partial' : 'paid'),
            'pay_via' => $paid > 0 ? ($data['pay_via'] ?? 'Cash') : null,
            'net_payable' => $net,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => auth()->id(),
        ];
    }

    private function normalizedItems(array $data): array
    {
        return collect($data['items'] ?? [])->map(function (array $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $discount = (float) ($item['discount'] ?? 0);
            return [
                'inventory_category_id' => $item['inventory_category_id'] ?? null,
                'inventory_product_id' => $item['inventory_product_id'],
                'unit_price' => $price,
                'quantity' => $qty,
                'discount' => $discount,
                'total_price' => max(($price * $qty) - $discount, 0),
            ];
        })->values()->all();
    }

    private function requireAccountWhenPaid(array $data): void
    {
        if ((float) ($data['paid_amount'] ?? 0) > 0 && empty($data['office_account_id'])) {
            throw ValidationException::withMessages([
                'office_account_id' => 'Select an office account when a paid amount is entered.',
            ]);
        }
    }

    private function recordOfficeTransaction(string $type, float $amount, ?int $accountId, string $headName, string $refNo, $date, ?string $payVia, ?string $remarks): void
    {
        if ($amount <= 0 || !$accountId) {
            return;
        }

        $head = OfficeVoucherHead::firstOrCreate(
            ['name' => $headName, 'type' => $type === 'deposit' ? 'income' : 'expense'],
            ['status' => true]
        );

        $account = OfficeAccount::lockForUpdate()->findOrFail($accountId);
        $newBalance = $type === 'deposit'
            ? (float) $account->current_balance + $amount
            : (float) $account->current_balance - $amount;

        OfficeTransaction::create([
            'office_account_id' => $account->id,
            'office_voucher_head_id' => $head->id,
            'type' => $type,
            'ref_no' => $refNo,
            'description' => trim($headName.' '.$refNo.'. '.$remarks),
            'pay_via' => $payVia ?: 'Cash',
            'amount' => $amount,
            'debit' => $type === 'expense' ? $amount : 0,
            'credit' => $type === 'deposit' ? $amount : 0,
            'balance_after' => $newBalance,
            'transaction_date' => $date,
            'created_by' => auth()->id(),
        ]);

        $account->update(['current_balance' => $newBalance]);
    }
}
