<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\SubscriptionApprovedMail;
use App\Mail\SubscriptionRejectedMail;
use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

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
        // Idempotency guard — never re-process a transaction that's already been decided.
        if ($transaction->status !== 'pending') {
            return back()->with('error', "Transaction #{$transaction->reference_no} has already been {$transaction->status} — no action taken.");
        }

        $tenant = Tenant::find($transaction->tenant_id);
        $plan   = $transaction->plan;

        if (! $tenant || ! $plan) {
            return back()->with('error', "Cannot approve transaction #{$transaction->reference_no} — the related school or plan no longer exists.");
        }

        DB::transaction(function () use ($transaction, $tenant, $plan) {
            $expiry = $plan->calculateExpiry();

            $transaction->update([
                'status'         => 'approved',
                'payment_status' => 'paid',
                'approved_at'    => now(),
                'approved_by'    => auth('admin')->id(),
            ]);

            $tenant->update([
                'plan'                => $plan->slug,
                'status'              => 'active',
                'payment_status'      => 'paid',
                'subscription_start'  => now()->toDateString(),
                'subscription_expiry' => $expiry?->toDateString(),
            ]);
        });

        $tenant->refresh();

        // Email failures must never undo a financial state change that already committed.
        try {
            if ($tenant->email) {
                Mail::to($tenant->email)->queue(new SubscriptionApprovedMail($tenant, $plan, $transaction));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $warning = $plan->is_active ? '' : ' Note: this plan is currently marked inactive (not offered to new schools).';

        return back()->with('success', "Transaction #{$transaction->reference_no} approved. {$tenant->name} is now on the {$plan->name} plan.{$warning}");
    }

    /**
     * Reject a pending transaction.
     */
    public function reject(Request $request, SubscriptionTransaction $transaction)
    {
        // Idempotency guard — never re-process a transaction that's already been decided.
        if ($transaction->status !== 'pending') {
            return back()->with('error', "Transaction #{$transaction->reference_no} has already been {$transaction->status} — no action taken.");
        }

        $reason = $request->input('reason');

        $transaction->update([
            'status'      => 'rejected',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
            'notes'       => $reason ?: $transaction->notes,
        ]);

        $tenant = Tenant::find($transaction->tenant_id);

        if ($tenant && $tenant->email) {
            try {
                Mail::to($tenant->email)->queue(new SubscriptionRejectedMail($tenant, $transaction, $reason));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', "Transaction #{$transaction->reference_no} rejected.");
    }

    public function destroy(SubscriptionTransaction $transaction)
    {
        $transaction->delete();
        return back()->with('success', 'Transaction deleted.');
    }
}