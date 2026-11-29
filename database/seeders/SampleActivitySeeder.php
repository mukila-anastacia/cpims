<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Six months of sample purchasing activity (June to November 2026) so the dashboard chart,
 * cards and lists have something to show. Development and testing only. Run it once:
 *   php artisan db:seed --class=SampleActivitySeeder
 */
class SampleActivitySeeder extends Seeder
{
    private array $users = [];
    private array $items = [];
    private array $vendors = [];

    public function run(): void
    {
        if (DB::table('users')->where('username', 'kevin')->exists()) {
            $this->command?->info('Sample activity is already in the database, nothing added.');
            return;
        }

        DB::transaction(function () {
            $this->addPeopleAndCatalogue();
            foreach ($this->requests() as $spec) {
                $this->addRequest(...$spec);
            }
        });
    }

    private function addPeopleAndCatalogue(): void
    {
        $joined = Carbon::parse('2026-05-18 09:00');
        $stamp = fn (array $rows) => array_map(fn ($r) => $r + ['created_at' => $joined, 'updated_at' => $joined], $rows);
        $id = fn (string $table, string $name) => DB::table($table)->where('name', $name)->value('id');

        // Managers and requesters for the branches that had none. Password: rana@2026
        $pw = Hash::make('rana@2026');
        foreach ([
            ['Branch Manager', 'Westlands', 'Wanjiku Kariuki', 'manager.westlands'],
            ['Requester', 'Westlands', 'Kevin Ochieng', 'kevin'],
            ['Branch Manager', 'Mombasa', 'Salim Mohamed', 'manager.mombasa'],
            ['Requester', 'Mombasa', 'Zawadi Mwende', 'zawadi'],
            ['Branch Manager', 'Kisumu', 'Akinyi Odera', 'manager.kisumu'],
            ['Requester', 'Kisumu', 'Collins Omondi', 'collins'],
            ['Branch Manager', 'Nakuru', 'Daniel Cheruiyot', 'manager.nakuru'],
            ['Requester', 'Nakuru', 'Mercy Wambui', 'mercy'],
        ] as [$role, $branch, $name, $username]) {
            DB::table('users')->insert([
                'branch_id' => $id('branches', $branch), 'role_id' => $id('roles', $role), 'full_name' => $name,
                'username' => $username, 'email' => $username . '@asolar.test', 'password' => $pw,
                'status' => 'active', 'created_at' => $joined, 'updated_at' => $joined,
            ]);
        }

        DB::table('items')->insert($stamp([
            ['category_id' => $id('categories', 'Solar panels'), 'name' => 'Solar street light 100W', 'unit' => 'pcs'],
            ['category_id' => $id('categories', 'Inverters and controllers'), 'name' => 'Pure sine inverter 3kW', 'unit' => 'pcs'],
            ['category_id' => $id('categories', 'Installation materials'), 'name' => 'Earthing rod kit', 'unit' => 'kits'],
        ]));

        DB::table('vendors')->insert($stamp([
            ['name' => 'Nairobi Power Solutions Ltd', 'contact_person' => 'Esther Wairimu', 'phone' => '0722000105', 'email' => 'sales@nairobipower.test', 'tax_pin' => 'P000000005E'],
            ['name' => 'Coast Energy Traders', 'contact_person' => 'Omar Abdalla', 'phone' => '0733000106', 'email' => 'orders@coastenergy.test', 'tax_pin' => 'P000000006F'],
            ['name' => 'Lakeside Electrical Supplies', 'contact_person' => 'Tom Okoth', 'phone' => '0711000107', 'email' => 'info@lakeside.test', 'tax_pin' => 'P000000007G'],
        ]));

        // Budgets for the two earlier quarters, same KES 500,000 per branch and category as Oct to Dec
        $rows = [];
        foreach (DB::table('branches')->pluck('id') as $b) {
            foreach (DB::table('categories')->pluck('id') as $c) {
                foreach ([['2026-04-01', '2026-06-30'], ['2026-07-01', '2026-09-30']] as [$from, $to]) {
                    $rows[] = ['branch_id' => $b, 'category_id' => $c, 'period_start' => $from, 'period_end' => $to, 'amount' => 500000];
                }
            }
        }
        DB::table('budgets')->insert($stamp($rows));

        $this->users = DB::table('users')->pluck('id', 'username')->all();
        $this->items = DB::table('items')->get()->keyBy('name')->all();
        $this->vendors = DB::table('vendors')->pluck('id', 'name')->all();
    }

    /**
     * [requester, submitted, lines [item, qty, estimate], outcome, vendor, justification]
     * Outcomes: closed, invoice_exception, received, ordered, approved, pending_l1/l2/l3, rejected, returned, draft
     */
    private function requests(): array
    {
        return [
            // June
            ['amina', '2026-06-04 09:40', [['Mono solar panel 450W', 12, 14500]], 'closed', 'SunTech Distributors Ltd', 'Panels for the Ruiru school installation'],
            ['john', '2026-06-11 11:15', [['Solar cable 6mm', 300, 180], ['MC4 connector pair', 40, 350]], 'closed', 'PowerGrid Supplies', 'Cable stock for June installations'],
            ['kevin', '2026-06-18 14:05', [['Gel battery 100Ah', 6, 24500]], 'closed', 'Kenya Solar Wholesalers', 'Backup batteries for the Parklands clinic'],
            ['mercy', '2026-06-25 10:20', [['Aluminium mounting rail 4.2m', 10, 3200]], 'rejected', null, 'Rails for Lanet site'],
            // July
            ['zawadi', '2026-07-03 08:50', [['Hybrid inverter 5kW', 2, 118000], ['Charge controller 60A', 4, 9800]], 'closed', 'VoltEdge Electricals', 'Nyali hotel backup system'],
            ['collins', '2026-07-14 13:30', [['Mono solar panel 550W', 8, 17800]], 'closed', 'Lakeside Electrical Supplies', 'Panels for the Kondele water pump'],
            ['amina', '2026-07-22 09:10', [['Battery cable 35mm', 60, 950], ['Solar cable 6mm', 200, 180]], 'closed', 'PowerGrid Supplies', 'Cable restock'],
            // August
            ['john', '2026-08-05 10:45', [['Lithium battery 200Ah', 3, 85000]], 'closed', 'Kenya Solar Wholesalers', 'Storage for the Karen residence project'],
            ['mercy', '2026-08-19 15:00', [['Aluminium mounting rail 4.2m', 20, 3200], ['Earthing rod kit', 6, 4800]], 'closed', 'Nairobi Power Solutions Ltd', 'Mounting for the Naivasha farm installation'],
            ['kevin', '2026-08-26 09:25', [['Charge controller 60A', 6, 9800]], 'closed', 'VoltEdge Electricals', 'Replacement controllers for service calls'],
            // September
            ['zawadi', '2026-09-02 08:30', [['Mono solar panel 450W', 20, 14500]], 'closed', 'Coast Energy Traders', 'Panels for the Bamburi warehouse roof'],
            ['collins', '2026-09-10 11:40', [['Gel battery 100Ah', 8, 24500]], 'closed', 'Lakeside Electrical Supplies', 'Batteries for the Kisumu county offices'],
            ['amina', '2026-09-16 14:20', [['Pure sine inverter 3kW', 2, 62000]], 'closed', 'VoltEdge Electricals', 'Inverters for two Kasarani homes'],
            ['john', '2026-09-23 10:00', [['MC4 connector pair', 60, 350], ['Solar cable 6mm', 400, 180]], 'closed', 'PowerGrid Supplies', 'Cable stock for September jobs'],
            // October
            ['kevin', '2026-10-02 09:15', [['Mono solar panel 550W', 12, 17800]], 'closed', 'SunTech Distributors Ltd', 'Panels for the Westlands office block'],
            ['mercy', '2026-10-09 13:50', [['Lithium battery 200Ah', 2, 85000]], 'closed', 'Kenya Solar Wholesalers', 'Storage for the Nakuru supermarket'],
            ['zawadi', '2026-10-15 10:30', [['Gel battery 100Ah', 6, 24500]], 'closed', 'Coast Energy Traders', 'Battery replacements, Likoni customers'],
            ['collins', '2026-10-23 11:05', [['Earthing rod kit', 10, 4800], ['Aluminium mounting rail 4.2m', 8, 3200]], 'received', 'Lakeside Electrical Supplies', 'Materials for the Kisumu church installation'],
            // November
            ['john', '2026-11-02 09:30', [['Mono solar panel 450W', 16, 14500]], 'invoice_exception', 'SunTech Distributors Ltd', 'Panels for the Karen estate project'],
            ['zawadi', '2026-11-04 10:10', [['Lithium battery 200Ah', 3, 85000]], 'received', 'Coast Energy Traders', 'Storage for the Diani resort system'],
            ['kevin', '2026-11-09 14:40', [['Hybrid inverter 5kW', 1, 118000], ['Charge controller 60A', 2, 9800]], 'ordered', 'VoltEdge Electricals', 'Inverter for the Lavington residence'],
            ['collins', '2026-11-11 08:55', [['Mono solar panel 550W', 6, 17800]], 'ordered', 'Lakeside Electrical Supplies', 'Panels for the Kibos dispensary'],
            ['mercy', '2026-11-16 11:20', [['Solar cable 6mm', 500, 180], ['MC4 connector pair', 50, 350]], 'ordered', 'Nairobi Power Solutions Ltd', 'Cable stock for Nakuru installations'],
            ['amina', '2026-11-18 09:45', [['Aluminium mounting rail 4.2m', 15, 3200], ['Earthing rod kit', 4, 4800]], 'closed', 'PowerGrid Supplies', 'Mounting for the Mwiki school roof'],
            ['john', '2026-11-20 10:35', [['Gel battery 100Ah', 4, 24500]], 'approved', null, 'Battery replacements for Karen customers'],
            ['mercy', '2026-11-20 15:10', [['Earthing rod kit', 3, 4800]], 'returned', null, 'Earthing for the Bahati site'],
            ['amina', '2026-11-24 09:05', [['Hybrid inverter 5kW', 2, 118000], ['Charge controller 60A', 2, 9800]], 'pending_l3', null, 'Backup system for the Kasarani mall'],
            ['zawadi', '2026-11-25 13:15', [['Gel battery 100Ah', 6, 24500]], 'pending_l2', null, 'Batteries for the Mtwapa hospital'],
            ['kevin', '2026-11-26 10:50', [['Mono solar panel 450W', 8, 14500]], 'pending_l1', null, 'Panels for the Spring Valley home'],
            ['collins', '2026-11-27 11:30', [['Battery cable 35mm', 40, 950]], 'pending_l1', null, 'Cable for the Kisumu battery bank upgrade'],
            ['john', '2026-11-28 16:00', [['Solar street light 100W', 6, 12500]], 'draft', null, 'Street lights for the Karen estate road'],
        ];
    }

    private function addRequest(string $requester, string $submitted, array $lines, string $outcome, ?string $vendor, string $why): void
    {
        $submittedAt = Carbon::parse($submitted);
        $createdAt = $submittedAt->copy()->subHours(3);
        $requesterId = $this->users[$requester];
        $branchId = DB::table('users')->where('id', $requesterId)->value('branch_id');
        $categoryId = $this->items[$lines[0][0]]->category_id;
        $total = array_sum(array_map(fn ($l) => $l[1] * $l[2], $lines));
        $isDraft = $outcome === 'draft';

        // Same item asked for by any branch in the last 14 days (BR-04)
        $itemIds = array_map(fn ($l) => $this->items[$l[0]]->id, $lines);
        $duplicate = ! $isDraft && DB::table('request_lines')->join('purchase_requests', 'purchase_requests.id', '=', 'request_lines.purchase_request_id')
            ->whereIn('request_lines.item_id', $itemIds)->whereNotNull('purchase_requests.submitted_at')
            ->where('purchase_requests.submitted_at', '>=', $submittedAt->copy()->subDays(14))->exists();

        // Over budget when this request plus what is already committed exceeds the quarter's budget
        $budget = DB::table('budgets')->where('branch_id', $branchId)->where('category_id', $categoryId)
            ->where('period_start', '<=', $submittedAt->toDateString())->where('period_end', '>=', $submittedAt->toDateString())->first();
        $committed = $budget ? (float) DB::table('purchase_requests')->where('branch_id', $branchId)->where('category_id', $categoryId)
            ->whereIn('status', ['approved', 'ordered', 'received', 'closed'])
            ->whereBetween('submitted_at', [$budget->period_start, $budget->period_end . ' 23:59:59'])->sum('total_estimate') : 0;
        $overBudget = ! $isDraft && $budget && $committed + $total > (float) $budget->amount;

        $requestId = DB::table('purchase_requests')->insertGetId([
            'request_no' => 'TMP-' . uniqid(), 'branch_id' => $branchId, 'category_id' => $categoryId, 'requester_id' => $requesterId,
            'status' => 'draft', 'total_estimate' => $total, 'needed_by' => $submittedAt->copy()->addDays(21)->toDateString(),
            'justification' => $why, 'duplicate_flag' => $duplicate,
            'duplicate_justification' => $duplicate ? 'Different site and customer, stock is not shared between branches' : null,
            'budget_exception' => $overBudget, 'current_level' => 0,
            'submitted_at' => $isDraft ? null : $submittedAt, 'created_at' => $createdAt, 'updated_at' => $isDraft ? $submittedAt : $createdAt,
        ]);
        DB::table('purchase_requests')->where('id', $requestId)->update(['request_no' => sprintf('PR-%04d', $requestId)]);
        $requestNo = sprintf('PR-%04d', $requestId);

        $lineIds = [];
        foreach ($lines as [$item, $qty, $cost]) {
            $lineIds[] = DB::table('request_lines')->insertGetId([
                'purchase_request_id' => $requestId, 'item_id' => $this->items[$item]->id, 'quantity' => $qty,
                'unit_cost_est' => $cost, 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);
        }

        if ($isDraft) {
            return;
        }

        // Approval chain from the rules: every level whose lower limit is below the value
        $rules = DB::table('approval_rules')->where('is_active', true)->where('min_value', '<', $total)->orderBy('level')->get();
        $approvers = $rules->map(fn ($r) => DB::table('users')->where('role_id', $r->role_id)->where('status', 'active')
            ->when(DB::table('roles')->where('id', $r->role_id)->value('name') === 'Branch Manager', fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('id')->value('id'))->values()->all();

        $stopAt = match ($outcome) {
            'pending_l1', 'rejected', 'returned' => 1,
            'pending_l2' => 2,
            'pending_l3' => 3,
            default => count($approvers) + 1,
        };

        $when = $submittedAt->copy();
        foreach ($approvers as $i => $approverId) {
            $level = $i + 1;
            if ($level < $stopAt) {
                $when = $when->copy()->addDay()->setTime(10 + $level, 15);
                $decision = ['approved', null, $when];
            } elseif ($level === $stopAt && $outcome === 'rejected') {
                $when = $when->copy()->addDay()->setTime(11, 30);
                $decision = ['rejected', 'Rails are already in stock at the Nakuru store from the last order.', $when];
            } elseif ($level === $stopAt && $outcome === 'returned') {
                $when = $when->copy()->addDay()->setTime(9, 40);
                $decision = ['returned', 'Please attach the site survey for Bahati and confirm the number of kits.', $when];
            } else {
                $decision = ['pending', null, null];
            }
            DB::table('approvals')->insert([
                'purchase_request_id' => $requestId, 'level' => $level, 'approver_id' => $approverId,
                'decision' => $decision[0], 'comment' => $decision[1], 'decided_at' => $decision[2],
                'created_at' => $submittedAt, 'updated_at' => $decision[2] ?? $submittedAt,
            ]);
            if ($level === $stopAt && str_starts_with($outcome, 'pending')) {
                $name = DB::table('users')->where('id', $requesterId)->value('full_name');
                $branch = DB::table('branches')->where('id', $branchId)->value('name');
                DB::table('notifications')->insert([
                    'user_id' => $approverId, 'message' => "Request {$requestNo} from {$name} ({$branch}) needs your approval.",
                    'link' => "/requests/{$requestId}", 'is_read' => false,
                    'created_at' => $when, 'updated_at' => $when,
                ]);
            }
            if ($level === $stopAt) {
                break;
            }
        }

        if (in_array($outcome, ['pending_l1', 'pending_l2', 'pending_l3', 'rejected', 'returned'], true)) {
            $status = str_starts_with($outcome, 'pending') ? 'in_approval' : $outcome;
            DB::table('purchase_requests')->where('id', $requestId)->update([
                'status' => $status, 'current_level' => $stopAt, 'updated_at' => $when,
            ]);
            return;
        }

        $approvedAt = $when;
        DB::table('purchase_requests')->where('id', $requestId)->update([
            'status' => 'approved', 'current_level' => count($approvers), 'updated_at' => $approvedAt,
        ]);
        if ($outcome === 'approved') {
            return;
        }

        // Quotations: three above KES 100,000 (BR-06), the chosen vendor is the lowest
        $quotedAt = $approvedAt->copy()->addDay()->setTime(10, 0);
        $others = array_values(array_diff(array_keys($this->vendors), [$vendor]));
        $quoteVendors = $total > 100000 ? [$vendor, $others[$requestId % count($others)], $others[($requestId + 3) % count($others)]] : [$vendor];
        $selectedQuote = null;
        $prices = [];
        foreach (array_values(array_unique($quoteVendors)) as $q => $name) {
            $factor = $q === 0 ? 0.96 + ($requestId % 4) / 100 : 1.03 + $q * 0.025;
            $quoteId = DB::table('quotations')->insertGetId([
                'purchase_request_id' => $requestId, 'vendor_id' => $this->vendors[$name], 'delivery_days' => 5 + ($requestId + $q) % 5,
                'valid_until' => $quotedAt->copy()->addDays(30)->toDateString(), 'is_selected' => $q === 0,
                'created_at' => $quotedAt, 'updated_at' => $quotedAt,
            ]);
            foreach ($lines as $l => [$item, $qty, $cost]) {
                $price = round($cost * $factor, -1);
                DB::table('quotation_lines')->insert([
                    'quotation_id' => $quoteId, 'request_line_id' => $lineIds[$l], 'unit_price' => $price,
                    'created_at' => $quotedAt, 'updated_at' => $quotedAt,
                ]);
                if ($q === 0) {
                    $prices[$l] = $price;
                }
            }
            if ($q === 0) {
                $selectedQuote = $quoteId;
            }
        }

        // Purchase order
        $issuedAt = $quotedAt->copy()->addDay()->setTime(14, 20);
        $poTotal = array_sum(array_map(fn ($l, $i) => $l[1] * $prices[$i], $lines, array_keys($lines)));
        $deliveryDays = 5 + $requestId % 4;
        $poStatus = match ($outcome) { 'ordered' => 'issued', 'received', 'invoice_exception' => 'received', default => 'closed' };
        $poId = DB::table('purchase_orders')->insertGetId([
            'po_no' => 'TMP-' . uniqid(), 'purchase_request_id' => $requestId, 'quotation_id' => $selectedQuote,
            'vendor_id' => $this->vendors[$vendor], 'issued_by' => $this->users['procurement'], 'status' => $poStatus,
            'total' => $poTotal, 'expected_delivery' => $issuedAt->copy()->addDays($deliveryDays)->toDateString(),
            'issued_at' => $issuedAt, 'created_at' => $issuedAt, 'updated_at' => $issuedAt,
        ]);
        DB::table('purchase_orders')->where('id', $poId)->update(['po_no' => sprintf('PO-%04d', $poId)]);
        $poLineIds = [];
        foreach ($lines as $l => [$item, $qty]) {
            $poLineIds[$l] = DB::table('po_lines')->insertGetId([
                'purchase_order_id' => $poId, 'request_line_id' => $lineIds[$l], 'item_id' => $this->items[$item]->id,
                'quantity' => $qty, 'unit_price' => $prices[$l], 'created_at' => $issuedAt, 'updated_at' => $issuedAt,
            ]);
        }
        DB::table('purchase_requests')->where('id', $requestId)->update(['status' => 'ordered', 'updated_at' => $issuedAt]);
        if ($outcome === 'ordered') {
            return;
        }

        // Goods received at the branch store
        $receivedAt = $issuedAt->copy()->addDays($deliveryDays)->setTime(11, 45)->min(now()->subDays(3)->setTime(11, 45));
        $store = ['Kasarani' => 'store.kasarani', 'Karen' => 'store.karen'][DB::table('branches')->where('id', $branchId)->value('name')] ?? $requester;
        $receiptId = DB::table('goods_receipts')->insertGetId([
            'receipt_no' => 'TMP-' . uniqid(), 'purchase_order_id' => $poId, 'received_by' => $this->users[$store],
            'received_at' => $receivedAt, 'delivery_note_no' => 'DN-' . (4100 + $requestId * 7),
            'created_at' => $receivedAt, 'updated_at' => $receivedAt,
        ]);
        DB::table('goods_receipts')->where('id', $receiptId)->update(['receipt_no' => sprintf('GRN-%04d', $receiptId)]);
        foreach ($lines as $l => [$item, $qty]) {
            DB::table('receipt_lines')->insert([
                'goods_receipt_id' => $receiptId, 'po_line_id' => $poLineIds[$l], 'qty_received' => $qty,
                'item_condition' => 'good', 'created_at' => $receivedAt, 'updated_at' => $receivedAt,
            ]);
        }
        DB::table('purchase_requests')->where('id', $requestId)->update(['status' => 'received', 'updated_at' => $receivedAt]);
        if ($outcome === 'received') {
            return;
        }

        // Invoice: matched, or one line billed above the order price
        $invoicedAt = $receivedAt->copy()->addDays(2)->setTime(15, 10)->min(now()->subDay()->setTime(15, 10));
        $exception = $outcome === 'invoice_exception';
        $invoicePrices = $prices;
        if ($exception) {
            $invoicePrices[0] = round($prices[0] * 1.06, -1);
        }
        $invoiceTotal = array_sum(array_map(fn ($l, $i) => $l[1] * $invoicePrices[$i], $lines, array_keys($lines)));
        $invoiceId = DB::table('invoices')->insertGetId([
            'purchase_order_id' => $poId, 'vendor_id' => $this->vendors[$vendor], 'invoice_no' => 'INV-' . $invoicedAt->format('ym') . '-' . (300 + $requestId),
            'invoice_date' => $invoicedAt->toDateString(), 'total' => $invoiceTotal, 'entered_by' => $this->users['finance'],
            'match_status' => $exception ? 'exception' : 'matched', 'created_at' => $invoicedAt, 'updated_at' => $invoicedAt,
        ]);
        foreach ($lines as $l => [$item, $qty]) {
            DB::table('invoice_lines')->insert([
                'invoice_id' => $invoiceId, 'po_line_id' => $poLineIds[$l], 'quantity' => $qty, 'unit_price' => $invoicePrices[$l],
                'created_at' => $invoicedAt, 'updated_at' => $invoicedAt,
            ]);
        }
        if (! $exception) {
            DB::table('purchase_orders')->where('id', $poId)->update(['status' => 'closed', 'updated_at' => $invoicedAt]);
            DB::table('purchase_requests')->where('id', $requestId)->update(['status' => 'closed', 'updated_at' => $invoicedAt]);
        }
    }
}
