<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * All schools with their subscription status.
     * Tabs: All | Active | Inactive | Expired
     */
    public function index(Request $request)
    {
        $query = Tenant::with('subscriptionTransactions');

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('name', 'like', "%{$q}%")
                   ->orWhere('email', 'like', "%{$q}%")
                   ->orWhere('subdomain', 'like', "%{$q}%");
            });
        }

        // Filter by subscription status
        $tab = $request->get('tab', 'all');
        $query->when($tab === 'active', function ($q) {
            $q->where('status', 'active')
              ->where(function ($qb) {
                  $qb->whereNull('subscription_expiry')
                     ->orWhere('subscription_expiry', '>', now());
              });
        })->when($tab === 'inactive', fn ($q) => $q->where('status', 'suspended'))
          ->when($tab === 'expired', function ($q) {
              $q->whereNotNull('subscription_expiry')
                ->where('subscription_expiry', '<', now());
          });

        $tenants = $query->latest()->paginate(25)->withQueryString();
        $plans   = Plan::where('is_active', true)->get();

        // Counts for tab badges
        $counts = [
            'all'      => Tenant::count(),
            'active'   => Tenant::where('status', 'active')->where(fn ($q) => $q->whereNull('subscription_expiry')->orWhere('subscription_expiry', '>', now()))->count(),
            'inactive' => Tenant::where('status', 'suspended')->count(),
            'expired'  => Tenant::whereNotNull('subscription_expiry')->where('subscription_expiry', '<', now())->count(),
        ];

        return view('central.superadmin.subscriptions.index', compact('tenants', 'plans', 'tab', 'counts'));
    }

    /**
     * Subscription transaction log (Pending Requests).
     */
    public function transactions(Request $request)
    {
        $query = SubscriptionTransaction::with(['tenant', 'plan'])->latest();

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $transactions = $query->paginate(25)->withQueryString();

        return view('central.superadmin.subscriptions.transactions', compact('transactions'));
    }

    /**
     * Approve a pending transaction — update tenant plan + subscription dates.
     */
    public function approve(SubscriptionTransaction $transaction)
    {
        $transaction->update([
            'status'      => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        // Update the tenant's plan and subscription period
        $tenant = Tenant::find($transaction->tenant_id);
        $plan   = $transaction->plan;

        if ($tenant && $plan) {
            $expiry = $plan->calculateExpiry();
            $tenant->update([
                'plan'                 => $plan->slug,
                'status'               => 'active',
                'payment_status'       => $transaction->payment_status,
                'subscription_start'   => now()->toDateString(),
                'subscription_expiry'  => $expiry?->toDateString(),
            ]);
        }

        return back()->with('success', "Transaction #{$transaction->reference_no} approved. School plan updated.");
    }

    /**
     * Reject a pending transaction.
     */
    public function reject(SubscriptionTransaction $transaction)
    {
        $transaction->update([
            'status'      => 'rejected',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        return back()->with('success', "Transaction #{$transaction->reference_no} rejected.");
    }

    public function destroy(SubscriptionTransaction $transaction)
    {
        $transaction->delete();
        return back()->with('success', 'Transaction deleted.');
    }
}