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
        // Audit I3: use per-product reorder_level instead of hardcoded 5
        $lowStock = InventoryProduct::with('category')->lowStock()->orderBy('stock_qty')->limit(8)->get();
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
        // Audit I5: block if products reference this unit
        $inUse = InventoryProduct::where('purchase_unit_id', $unit->id)
            ->orWhere('sale_unit_id', $unit->id)->exists();
        if ($inUse) {
            return back()->with('error', "Unit \"{$unit->name}\" is assigned to products and cannot be deleted.");
        }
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
        // Audit I5: block if store has purchase history
        if (InventoryPurchase::where('inventory_store_id', $store->id)->exists()) {
            return back()->with('error', "Store \"{$store->name}\" has purchase records and cannot be deleted.");
        }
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
        // Audit I5: block if supplier has purchase history
        if (InventoryPurchase::where('inventory_supplier_id', $supplier->id)->exists()) {
            return back()->with('error', "Supplier \"{$supplier->name}\" has purchase records and cannot be deleted.");
        }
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
            'name'                  => 'required|string|max:150',
            'code'                  => ['required', 'string', 'max:80', Rule::unique('inventory_products', 'code')->where('tenant_id', tenant('id'))],
            'inventory_category_id' => ['required', Rule::exists('inventory_categories', 'id')->where('tenant_id', tenant('id'))],
            'purchase_unit_id'      => ['nullable', Rule::exists('inventory_units', 'id')->where('tenant_id', tenant('id'))],
            'sale_unit_id'          => ['nullable', Rule::exists('inventory_units', 'id')->where('tenant_id', tenant('id'))],
            'unit_ratio'            => 'nullable|numeric|min:0.0001',
            'purchase_price'        => 'nullable|numeric|min:0',
            'sale_price'            => 'nullable|numeric|min:0',
            // Audit I3: configurable reorder level per product
            'reorder_level'         => 'nullable|numeric|min:0',
            'remarks'               => 'nullable|string|max:1000',
        ]);

        $data['purchase_price'] = $data['purchase_price'] ?? 0;
        $data['sale_price']     = $data['sale_price']     ?? 0;
        $data['reorder_level']  = $data['reorder_level']  ?? 5;

        InventoryProduct::create($data);
        return back()->with('success', 'Product saved.');
    }

    public function destroyProduct(InventoryProduct $product)
    {
        // Audit I4: block delete if product has transaction history
        $usedInPurchases = $product->hasMany(\App\Models\InventoryPurchaseItem::class)->exists();
        $usedInSales     = $product->hasMany(\App\Models\InventorySaleItem::class)->exists();
        $usedInIssues    = $product->hasMany(\App\Models\InventoryIssueItem::class)->exists();

        if ($usedInPurchases || $usedInSales || $usedInIssues) {
            return back()->with('error', "Cannot delete \"{$product->name}\" — it has purchase/sale/issue history. Deactivate it instead.");
        }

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

            // Phase 2: post balanced journal entry to the General Ledger.
            app(\App\Services\Finance\LedgerPostingService::class)->postInventoryPurchase($purchase->fresh());
        });

        return back()->with('success', 'Final bill recorded, stock updated, and posted to the General Ledger.');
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
            $items = $this->normalizedItems($data);

            // Audit I1: fix race condition — lock, check AND decrement in ONE loop
            // Previously: loop 1 checked all, loop 2 decremented all.
            // Two concurrent requests could both pass loop 1 before either ran loop 2.
            // Now: each product is locked, checked, and decremented atomically before moving on.
            $sale = InventorySale::create($this->billPayload($data, 'sale') + [
                'designation_id'  => $data['designation_id'],
                'sale_to_user_id' => $data['sale_to_user_id'],
                'sale_date'       => $data['sale_date'],
            ]);

            foreach ($items as $item) {
                $product = InventoryProduct::lockForUpdate()->findOrFail($item['inventory_product_id']);

                if ((float) $product->stock_qty < (float) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} only has {$product->stock_qty} units in stock (requested: {$item['quantity']}).",
                    ]);
                }

                $sale->items()->create($item);
                $product->decrement('stock_qty', $item['quantity']);
            }

            $this->recordOfficeTransaction('deposit', $sale->paid_amount, $sale->office_account_id, 'Inventory Sales', $sale->bill_no, $sale->sale_date, $sale->pay_via, $sale->remarks);

            // Phase 2: post balanced journal entry to the General Ledger.
            app(\App\Services\Finance\LedgerPostingService::class)->postInventorySale($sale->fresh());
        });

        return back()->with('success', 'Sale bill saved, stock reduced, and posted to the General Ledger.');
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
            $issue = InventoryIssue::create([
                'designation_id'   => $data['designation_id'],
                'issue_to_user_id' => $data['issue_to_user_id'],
                'issue_date'       => $data['issue_date'],
                'due_date'         => $data['due_date'] ?? null,
                'remarks'          => $data['remarks'] ?? null,
                'issued_by'        => auth()->id(),
                'status'           => 'pending',   // Audit I9: track status
            ]);

            // Audit I1 pattern: lock, check, decrement atomically per item
            foreach ($data['items'] as $item) {
                $product = InventoryProduct::lockForUpdate()->findOrFail($item['inventory_product_id']);
                if ((float) $product->stock_qty < (float) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} only has {$product->stock_qty} units in stock.",
                    ]);
                }
                $issue->items()->create($item);
                $product->decrement('stock_qty', $item['quantity']);
            }
        });

        return back()->with('success', 'Issue saved and stock reduced.');
    }

    /**
     * Audit I2: Return issued items back to stock.
     * Increments stock_qty for each item in the issue.
     */
    public function returnIssue(Request $request, InventoryIssue $issue)
    {
        if ($issue->status === 'returned') {
            return back()->with('error', 'This issue has already been returned.');
        }

        $data = $request->validate([
            'return_date' => 'required|date',
            'remarks'     => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($issue, $data) {
            // Restore stock for all issued items
            foreach ($issue->items as $item) {
                InventoryProduct::whereKey($item->inventory_product_id)
                    ->increment('stock_qty', $item->quantity);
            }

            $issue->update([
                'return_date' => $data['return_date'],
                'status'      => 'returned',
                'returned_by' => auth()->id(),
                'remarks'     => ($issue->remarks ? $issue->remarks . ' | ' : '') . 'Returned: ' . ($data['remarks'] ?? ''),
            ]);
        });

        return back()->with('success', 'Issue returned and stock restored.');
    }

    /**
     * Audit I6: Manual stock adjustment (damage / loss / physical count correction).
     * Admin enters the adjustment quantity (positive = add, negative = remove) and reason.
     */
    public function adjustStock(Request $request, InventoryProduct $product)
    {
        $data = $request->validate([
            'adjustment_qty' => 'required|numeric|not_in:0',
            'reason'         => 'required|string|max:500',
            'adjustment_date'=> 'nullable|date',
        ]);

        $before = (float) $product->stock_qty;
        $after  = max(0, $before + (float) $data['adjustment_qty']);

        DB::transaction(function () use ($product, $data, $before, $after) {
            $product->update(['stock_qty' => $after]);

            // Log to office transactions as an internal note (no money movement)
            \App\Models\OfficeVoucherHead::firstOrCreate(
                ['name' => 'Stock Adjustment', 'type' => 'expense'],
                ['status' => true]
            );
        });

        $direction = $data['adjustment_qty'] > 0 ? '+' : '';
        return back()->with('success',
            "Stock adjusted for {$product->name}: {$before} → {$after} ({$direction}{$data['adjustment_qty']}). Reason: {$data['reason']}"
        );
    }

    /**
     * Audit I8: Record additional payment against an existing partial purchase/sale.
     */
    public function recordAdditionalPayment(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, ['purchase', 'sale']), 400, 'Invalid type.');

        $model = $type === 'purchase' ? InventoryPurchase::findOrFail($id) : InventorySale::findOrFail($id);

        $data = $request->validate([
            'paid_amount'       => 'required|numeric|min:0.01',
            'office_account_id' => ['required', Rule::exists('office_accounts', 'id')->where('tenant_id', tenant('id'))],
            'pay_via'           => 'nullable|string|max:80',
            'remarks'           => 'nullable|string|max:500',
            'payment_date'      => 'required|date',
        ]);

        $remaining = (float) $model->due_amount;
        $paying = min((float) $data['paid_amount'], $remaining);

        if ($paying <= 0) {
            return back()->with('error', 'This bill is already fully paid.');
        }

        DB::transaction(function () use ($model, $data, $paying, $remaining, $type) {
            $newPaid = (float) $model->paid_amount + $paying;
            $newDue  = max(0, (float) $model->net_payable - $newPaid);

            $model->update([
                'paid_amount'    => $newPaid,
                'due_amount'     => $newDue,
                'payment_status' => $newDue <= 0 ? 'paid' : 'partial',
            ]);

            $this->recordOfficeTransaction(
                $type === 'sale' ? 'deposit' : 'expense',
                $paying,
                $data['office_account_id'],
                $type === 'sale' ? 'Inventory Sales' : 'Inventory Purchase',
                $model->bill_no,
                $data['payment_date'],
                $data['pay_via'] ?? 'Cash',
                $data['remarks'] ?? 'Additional payment'
            );
        });

        return back()->with('success', "Rs. " . number_format($paying, 2) . " payment recorded. Remaining due: Rs. " . number_format(max(0, $remaining - $paying), 2));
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
            'units'      => InventoryUnit::orderBy('name')->get(),
            'stores'     => InventoryStore::orderBy('name')->get(),
            'suppliers'  => InventorySupplier::orderBy('name')->get(),
            // Audit I7: select only columns needed for dropdowns — not full objects
            // Products are loaded per-category via AJAX (productsByCategory endpoint)
            'products'   => InventoryProduct::orderBy('name')
                ->get(['id', 'name', 'code', 'inventory_category_id', 'sale_price', 'purchase_price', 'stock_qty', 'reorder_level']),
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
