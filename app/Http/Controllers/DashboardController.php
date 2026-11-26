<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private ApprovalService $approvals) {}

    /** Live counts for the home page, chosen by role (RPT-01). */
    public function index(Request $request): JsonResponse
    {
        $u = $request->user();
        $branchOnly = $u->hasRole('Requester', 'Branch Manager');

        $awaitingDelivery = PurchaseOrder::whereIn('status', ['issued', 'partly_received'])
            ->when($branchOnly, fn ($q) => $q->whereHas('purchaseRequest', fn ($r) => $r->where('branch_id', $u->branch_id)))->count();
        $card = fn (string $key, string $label, int $value, string $link) => compact('key', 'label', 'value', 'link');
        $pending = $card('pending_approvals', 'Waiting for your approval', $this->approvals->pendingFor($u)->count(), '/approvals');
        $delivery = $card('awaiting_delivery', 'Orders awaiting delivery', $awaitingDelivery, '/orders');
        $exceptions = $card('invoice_exceptions', 'Invoice exceptions', Invoice::where('match_status', 'exception')->count(), '/invoices');

        $cards = match ($u->role->name) {
            'Requester' => [
                $card('drafts', 'My drafts', PurchaseRequest::where('requester_id', $u->id)->where('status', 'draft')->count(), '/requests'),
                $card('in_approval', 'My requests in approval', PurchaseRequest::where('requester_id', $u->id)->where('status', 'in_approval')->count(), '/requests'),
                $card('returned', 'Returned to me', PurchaseRequest::where('requester_id', $u->id)->where('status', 'returned')->count(), '/requests'),
                $delivery,
            ],
            'Branch Manager' => [
                $pending,
                $card('in_approval', 'Branch requests in approval', PurchaseRequest::where('branch_id', $u->branch_id)->where('status', 'in_approval')->count(), '/requests'),
                $delivery,
            ],
            'Procurement Administrator' => [
                $pending,
                $card('approved_waiting', 'Approved, waiting for an order', PurchaseRequest::where('status', 'approved')->count(), '/quotations'),
                $delivery,
                $exceptions,
            ],
            'Finance Officer' => [
                $pending,
                $card('over_budget', 'Over-budget requests in approval', PurchaseRequest::where('budget_exception', true)->where('status', 'in_approval')->count(), '/approvals'),
                $card('to_invoice', 'Orders with goods received', PurchaseOrder::whereIn('status', ['partly_received', 'received'])->count(), '/invoices/new'),
                $exceptions,
            ],
            'Head Office Manager' => [
                $pending,
                $card('in_approval', 'Requests in approval', PurchaseRequest::where('status', 'in_approval')->count(), '/requests'),
                $delivery,
                $exceptions,
            ],
            default => [
                $card('active_users', 'Active users', User::where('status', 'active')->count(), '/users'),
                $card('locked_users', 'Locked accounts', User::where('status', 'locked')->count(), '/users'),
                $card('inactive_users', 'Inactive users', User::where('status', 'inactive')->count(), '/users'),
                $card('audit_today', 'Audit entries today', AuditLog::whereDate('created_at', now()->toDateString())->count(), '/audit-log'),
            ],
        };

        return response()->json([
            'cards' => $cards,
            'attention' => $this->attention($u),
            'chart' => $this->chart($u),
        ]);
    }

    /** Up to six things this user should act on now, newest first. */
    private function attention(User $u): array
    {
        $items = collect();
        $item = fn (string $title, string $detail, string $tag, string $link) => compact('title', 'detail', 'tag', 'link');
        $waited = function ($date) {
            if (! $date) return '';
            $d = (int) floor(now()->diffInDays($date, true));
            return $d === 0 ? 'today' : ($d === 1 ? '1 day ago' : "{$d} days ago");
        };

        foreach ($this->approvals->pendingFor($u) as $a) {
            $r = $a->purchaseRequest;
            $items->push($item("{$r->request_no} from {$r->branch->name}", 'KES ' . number_format((float) $r->total_estimate) . ' · submitted ' . $waited($r->submitted_at), 'Approve', "/requests/{$r->id}"));
        }

        if ($u->hasRole('Requester')) {
            PurchaseRequest::where('requester_id', $u->id)->whereIn('status', ['returned', 'draft'])->latest('updated_at')->take(6)->get()
                ->each(fn ($r) => $items->push($r->status === 'returned'
                    ? $item("{$r->request_no} was returned to you", 'Make the changes and submit it again', 'Fix', "/requests/{$r->id}")
                    : $item("{$r->request_no} is still a draft", 'Last changed ' . $waited($r->updated_at), 'Submit', "/requests/{$r->id}")));
        }

        if ($u->hasRole('Procurement Administrator')) {
            PurchaseRequest::with('branch')->where('status', 'approved')->oldest('updated_at')->take(6)->get()
                ->each(fn ($r) => $items->push($item("{$r->request_no} from {$r->branch->name}", 'Approved ' . $waited($r->updated_at) . ' and waiting for an order', 'Order', "/quotations/{$r->id}")));
        }

        if ($u->hasRole('Procurement Administrator', 'Finance Officer', 'Head Office Manager')) {
            Invoice::with('purchaseOrder')->where('match_status', 'exception')->latest('id')->take(6)->get()
                ->each(fn ($i) => $items->push($item("Invoice {$i->invoice_no} does not match", 'Order ' . ($i->purchaseOrder->po_no ?? '') . ' · KES ' . number_format((float) $i->total), 'Resolve', "/invoices/{$i->id}")));
        }

        if ($u->hasRole('System Administrator')) {
            User::where('status', 'locked')->take(6)->get()
                ->each(fn ($x) => $items->push($item("{$x->full_name} is locked out", 'Unlock the account in Team', 'Unlock', '/users')));
        }

        return $items->take(6)->values()->all();
    }

    /** Spending over the last six months and the split by branch or vendor, for management roles. */
    private function chart(User $u): ?array
    {
        if (! $u->hasRole('Procurement Administrator', 'Finance Officer', 'Head Office Manager')) {
            return null;
        }

        $start = now()->startOfMonth()->subMonths(5);
        $orders = PurchaseOrder::with(['vendor', 'purchaseRequest.branch'])
            ->where('status', '!=', 'cancelled')->where('issued_at', '>=', $start)->get();

        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $start->copy()->addMonths($i);
            $months[] = [
                'label' => $m->format('M'),
                'total' => round((float) $orders->filter(fn ($o) => $o->issued_at->format('Y-m') === $m->format('Y-m'))->sum('total'), 2),
            ];
        }

        $byVendor = $u->hasRole('Procurement Administrator');
        $thisMonth = $orders->filter(fn ($o) => $o->issued_at->format('Y-m') === now()->format('Y-m'));
        $split = $thisMonth->groupBy(fn ($o) => $byVendor ? $o->vendor->name : $o->purchaseRequest->branch->name)
            ->map(fn ($g, $name) => ['name' => $name, 'total' => round((float) $g->sum('total'), 2)])
            ->sortByDesc('total')->values()->take(6)->all();

        return [
            'months' => $months,
            'split_title' => $byVendor ? 'This month by vendor' : 'This month by branch',
            'split' => $split,
            'month_total' => round((float) $thisMonth->sum('total'), 2),
        ];
    }
}