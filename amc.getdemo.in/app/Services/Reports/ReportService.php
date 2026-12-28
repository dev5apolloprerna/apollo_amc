<?php

namespace App\Services\Reports;

use App\Models\AmcContract;
use App\Models\AmcRenewal;
use App\Models\Complaint;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\ServiceVisit;
use App\Models\User;
use App\Services\Service\ComplaintService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Business reports (period figures, 12-month trends, technician table) and Excel exports. */
class ReportService
{
    public const EXPORTS = [
        'contracts' => 'AMC contracts', 'renewals' => 'Renewals', 'visits' => 'Service visits', 'complaints' => 'Complaints',
        'invoices' => 'Invoices', 'payments' => 'Payments received', 'outstanding' => 'Outstanding invoices',
    ];

    public const FINANCIAL_EXPORTS = ['invoices', 'payments', 'outstanding'];

    public function __construct(private readonly TenantContext $tenant, private readonly BranchAccess $branches) {}

    public function summary(string $from, string $to, bool $financial): array
    {
        $tz = $this->tenant->company()->timezone;
        $today = CarbonImmutable::now($tz)->toDateString();
        $fromUtc = CarbonImmutable::parse($from, $tz)->startOfDay()->utc();
        $toUtc = CarbonImmutable::parse($to, $tz)->endOfDay()->utc();
        $c = fn () => $this->branches->scope(AmcContract::query());
        $v = fn () => $this->branches->scope(ServiceVisit::query());
        $cm = fn () => $this->branches->scope(Complaint::query());

        $active = $c()->whereIn('status', ['active', 'expiring_soon']);
        $due = $c()->whereDate('end_date', '>=', $from)->whereDate('end_date', '<=', min($to, $today))->whereNotIn('status', ['draft', 'cancelled'])->get(['id', 'status']);
        $renewedIds = AmcContract::whereIn('renewed_from_id', $due->pluck('id'))->whereNotIn('status', ['draft', 'cancelled'])->pluck('renewed_from_id')->unique();
        $lost = AmcRenewal::whereIn('amc_contract_id', $due->pluck('id'))->whereIn('status', ['lost', 'declined'])->count();

        $visits = $v()->whereDate('scheduled_date', '>=', $from)->whereDate('scheduled_date', '<=', $to)->where('status', '!=', 'cancelled')
            ->get(['id', 'status', 'scheduled_date', 'completed_at', 'technician_id', 'duration_minutes', 'kind']);
        $done = $visits->where('status', 'completed');
        $onTime = $done->filter(fn ($x) => $x->completed_at && CarbonImmutable::parse($x->completed_at)->setTimezone($tz)->toDateString() <= $x->scheduled_date->toDateString())->count();

        $complaints = $cm()->whereBetween('reported_at', [$fromUtc, $toUtc])->get(['id', 'status', 'reported_at', 'resolved_at', 'expected_resolution_at', 'assigned_technician_id', 'priority', 'amc_coverage']);
        $resolved = $complaints->filter(fn ($x) => $x->resolved_at);
        $slaMet = $resolved->filter(fn ($x) => $x->expected_resolution_at && $x->resolved_at->lte($x->expected_resolution_at))->count();
        $avgHours = $resolved->count() ? round($resolved->avg(fn ($x) => $x->reported_at->diffInMinutes($x->resolved_at) / 60), 1) : null;

        $out = [
            'period' => ['from' => $from, 'to' => $to],
            'contracts' => [
                'active' => (clone $active)->count(),
                'active_value' => round((float) (clone $active)->sum('contract_value'), 2),
                'new' => $c()->whereBetween('activated_at', [$fromUtc, $toUtc])->count(),
                'new_value' => round((float) $c()->whereBetween('activated_at', [$fromUtc, $toUtc])->sum('contract_value'), 2),
                'expiring_30' => (clone $active)->whereDate('end_date', '<=', CarbonImmutable::now($tz)->addDays(30)->toDateString())->count(),
                'expiring_90' => (clone $active)->whereDate('end_date', '<=', CarbonImmutable::now($tz)->addDays(90)->toDateString())->count(),
                'expiring_90_value' => round((float) (clone $active)->whereDate('end_date', '<=', CarbonImmutable::now($tz)->addDays(90)->toDateString())->sum('contract_value'), 2),
            ],
            'renewals' => [
                'due' => $due->count(), 'renewed' => $renewedIds->count(), 'lost' => $lost,
                'rate' => $due->count() ? round($renewedIds->count() * 100 / $due->count(), 1) : null,
                'open_pipeline' => AmcRenewal::whereNotIn('status', ['renewed', 'lost', 'declined'])->count(),
                'pipeline_value' => round((float) AmcRenewal::whereNotIn('status', ['renewed', 'lost', 'declined'])->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(proposed_value, current_value)')), 2),
            ],
            'service' => [
                'visits_planned' => $visits->count(), 'visits_completed' => $done->count(),
                'on_time_rate' => $done->count() ? round($onTime * 100 / $done->count(), 1) : null,
                'overdue_now' => $v()->where('status', 'overdue')->count(),
                'complaints' => $complaints->count(), 'complaints_resolved' => $resolved->count(),
                'sla_rate' => $resolved->count() ? round($slaMet * 100 / $resolved->count(), 1) : null,
                'avg_resolution_hours' => $avgHours,
                'complaints_by_priority' => collect(ComplaintService::PRIORITIES)->mapWithKeys(fn ($p) => [$p => $complaints->where('priority', $p)->count()]),
            ],
            'technicians' => $this->technicians($visits, $complaints, $tz),
            'trend' => $this->trend($to, $financial),
        ];

        if ($financial) {
            $inv = fn () => $this->branches->scope(CustomerInvoice::query())->where('status', '!=', 'cancelled');
            $pay = fn () => $this->branches->scope(CustomerPayment::query())->where('status', 'received');
            $out['finance'] = [
                'invoiced' => round((float) $inv()->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->sum('total_amount'), 2),
                'collected' => round((float) $pay()->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->sum('amount'), 2),
                'outstanding' => round((float) $inv()->whereIn('status', ['issued', 'partially_paid'])->sum('balance'), 2),
                'overdue' => round((float) $inv()->whereIn('status', ['issued', 'partially_paid'])->whereDate('due_date', '<', $today)->sum('balance'), 2),
                'gst_collected' => round((float) $inv()->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->sum('tax_amount'), 2),
                'top_customers' => $pay()->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->selectRaw('customer_id, SUM(amount) as total')->groupBy('customer_id')->orderByDesc('total')->limit(10)->with('customer:id,name,customer_code')->get()
                    ->map(fn ($r) => ['customer' => $r->customer?->name, 'code' => $r->customer?->customer_code, 'total' => round((float) $r->total, 2)])->values(),
                'ageing' => $this->ageing($today),
            ];
        }

        return $out;
    }

    private function technicians($visits, $complaints, string $tz): array
    {
        $ids = $visits->pluck('technician_id')->merge($complaints->pluck('assigned_technician_id'))->filter()->unique();
        $users = User::whereIn('id', $ids)->pluck('name', 'id');

        return $ids->map(function ($id) use ($visits, $complaints, $users, $tz) {
            $mine = $visits->where('technician_id', $id);
            $done = $mine->where('status', 'completed');
            $onTime = $done->filter(fn ($x) => $x->completed_at && CarbonImmutable::parse($x->completed_at)->setTimezone($tz)->toDateString() <= $x->scheduled_date->toDateString())->count();
            $comp = $complaints->where('assigned_technician_id', $id);
            $res = $comp->filter(fn ($x) => $x->resolved_at);

            return [
                'technician' => $users[$id] ?? '—', 'visits' => $mine->count(), 'completed' => $done->count(),
                'on_time_rate' => $done->count() ? round($onTime * 100 / $done->count(), 1) : null,
                'avg_minutes' => $done->whereNotNull('duration_minutes')->count() ? (int) round($done->whereNotNull('duration_minutes')->avg('duration_minutes')) : null,
                'complaints' => $comp->count(), 'complaints_resolved' => $res->count(),
                'sla_rate' => $res->count() ? round($res->filter(fn ($x) => $x->expected_resolution_at && $x->resolved_at->lte($x->expected_resolution_at))->count() * 100 / $res->count(), 1) : null,
            ];
        })->sortByDesc('completed')->values()->all();
    }

    /** Last 12 months up to $to. */
    private function trend(string $to, bool $financial): array
    {
        $tz = $this->tenant->company()->timezone;
        $end = CarbonImmutable::parse($to, $tz)->endOfMonth();
        $start = $end->subMonths(11)->startOfMonth();
        $months = [];
        for ($m = $start; $m->lte($end); $m = $m->addMonth()) {
            $months[$m->format('Y-m')] = ['month' => $m->format('M y'), 'visits_completed' => 0, 'complaints' => 0, 'new_contract_value' => 0.0, 'invoiced' => 0.0, 'collected' => 0.0];
        }
        $bucket = fn ($date) => CarbonImmutable::parse($date)->setTimezone($tz)->format('Y-m');
        foreach ($this->branches->scope(ServiceVisit::query())->where('status', 'completed')->whereBetween('completed_at', [$start->utc(), $end->utc()])->pluck('completed_at') as $d) {
            isset($months[$k = $bucket($d)]) && $months[$k]['visits_completed']++;
        }
        foreach ($this->branches->scope(Complaint::query())->whereBetween('reported_at', [$start->utc(), $end->utc()])->pluck('reported_at') as $d) {
            isset($months[$k = $bucket($d)]) && $months[$k]['complaints']++;
        }
        foreach ($this->branches->scope(AmcContract::query())->whereBetween('activated_at', [$start->utc(), $end->utc()])->get(['activated_at', 'contract_value']) as $r) {
            isset($months[$k = $bucket($r->activated_at)]) && $months[$k]['new_contract_value'] += (float) $r->contract_value;
        }
        if ($financial) {
            foreach ($this->branches->scope(CustomerInvoice::query())->where('status', '!=', 'cancelled')->whereDate('invoice_date', '>=', $start->toDateString())
                ->whereDate('invoice_date', '<=', $end->toDateString())->get(['invoice_date', 'total_amount']) as $r) {
                isset($months[$k = $r->invoice_date->format('Y-m')]) && $months[$k]['invoiced'] += (float) $r->total_amount;
            }
            foreach ($this->branches->scope(CustomerPayment::query())->where('status', 'received')->whereDate('payment_date', '>=', $start->toDateString())
                ->whereDate('payment_date', '<=', $end->toDateString())->get(['payment_date', 'amount']) as $r) {
                isset($months[$k = $r->payment_date->format('Y-m')]) && $months[$k]['collected'] += (float) $r->amount;
            }
        }

        return array_values(array_map(fn ($m) => array_merge($m, ['new_contract_value' => round($m['new_contract_value'], 2), 'invoiced' => round($m['invoiced'], 2), 'collected' => round($m['collected'], 2)]), $months));
    }

    private function ageing(string $today): array
    {
        $b = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, '90_plus' => 0.0];
        foreach ($this->branches->scope(CustomerInvoice::query())->whereIn('status', ['issued', 'partially_paid'])->get(['due_date', 'balance']) as $i) {
            $days = $i->due_date ? (int) CarbonImmutable::parse($i->due_date->toDateString())->diffInDays(CarbonImmutable::parse($today), false) : 0;
            $k = $days <= 0 ? 'current' : ($days <= 30 ? '1_30' : ($days <= 60 ? '31_60' : ($days <= 90 ? '61_90' : '90_plus')));
            $b[$k] += (float) $i->balance;
        }

        return array_map(fn ($v) => round($v, 2), $b);
    }

    // ------------------------------------------------------------------ exports

    /** Builds the workbook and returns the temp file path. */
    public function export(string $key, string $from, string $to): string
    {
        [$headers, $rows] = $this->exportRows($key, $from, $to);
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(self::EXPORTS[$key], 0, 31));
        foreach ($headers as $i => $h) {
            $sheet->setCellValue([$i + 1, 1], $h);
        }
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        $r = 2;
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $val) {
                // Formula-injection safe: text that looks like a formula is stored as text.
                if (is_string($val) && $val !== '' && in_array($val[0], ['=', '+', '-', '@'], true) && ! is_numeric($val)) {
                    $sheet->setCellValueExplicit([$i + 1, $r], $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue([$i + 1, $r], $val);
                }
            }
            $r++;
        }
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        $path = tempnam(sys_get_temp_dir(), 'apx').'.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }

    /** @return array{0: list<string>, 1: iterable<array>} */
    private function exportRows(string $key, string $from, string $to): array
    {
        $tz = $this->tenant->company()->timezone;
        $d = fn ($x) => $x ? CarbonImmutable::parse($x)->setTimezone($tz)->format('d-m-Y') : '';
        $range = fn (Builder $q, string $col) => $q->whereDate($col, '>=', $from)->whereDate($col, '<=', $to);

        return match ($key) {
            'contracts' => [['Contract no', 'Customer', 'Code', 'AMC type', 'Start', 'End', 'Status', 'Value', 'Tax', 'Total', 'Paid', 'Payment status', 'Equipment'],
                $range($this->branches->scope(AmcContract::query()), 'start_date')->with(['customer:id,name,customer_code', 'amcType:id,name'])->withCount('amcContractEquipment')->orderBy('start_date')->get()
                    ->map(fn ($c) => [$c->contract_no, $c->customer?->name, $c->customer?->customer_code, $c->amcType?->name, $d($c->start_date), $d($c->end_date), $c->status,
                        (float) $c->contract_value, (float) $c->tax_amount, (float) $c->total_amount, (float) $c->amount_paid, $c->payment_status, $c->amc_contract_equipment_count])],
            'renewals' => [['Contract no', 'Customer', 'Ends', 'Status', 'Owner', 'Current value', 'Proposed value', 'Next follow-up', 'Lost reason'],
                AmcRenewal::whereHas('amcContract', fn ($q) => $range($this->branches->scope($q), 'end_date'))
                    ->with(['amcContract' => fn ($q) => $q->with('customer:id,name'), 'assignedUser:id,name'])->get()
                    ->map(fn ($r) => [$r->amcContract?->contract_no, $r->amcContract?->customer?->name, $d($r->amcContract?->end_date), $r->status, $r->assignedUser?->name,
                        (float) $r->current_value, $r->proposed_value !== null ? (float) $r->proposed_value : null, $d($r->next_follow_up_date), $r->lost_reason])],
            'visits' => [['Visit no', 'Type', 'Date', 'Customer', 'Technician', 'Status', 'Completed at', 'Minutes on site', 'Contract', 'Complaint'],
                $range($this->branches->scope(ServiceVisit::query()), 'scheduled_date')->with(['customer:id,name', 'technician:id,name', 'amcContract:id,contract_no', 'complaint:id,complaint_no'])
                    ->orderBy('scheduled_date')->get()
                    ->map(fn ($v) => [$v->visit_no, $v->kind, $d($v->scheduled_date), $v->customer?->name, $v->technician?->name, $v->status,
                        $v->completed_at ? $v->completed_at->setTimezone($tz)->format('d-m-Y H:i') : '', $v->duration_minutes, $v->amcContract?->contract_no, $v->complaint?->complaint_no])],
            'complaints' => [['Complaint no', 'Reported', 'Customer', 'Equipment', 'Priority', 'Source', 'AMC', 'Warranty', 'Chargeable', 'Technician', 'Status', 'Respond by', 'Resolved', 'Deadline met'],
                $this->branches->scope(Complaint::query())->whereBetween('reported_at', [CarbonImmutable::parse($from, $tz)->startOfDay()->utc(), CarbonImmutable::parse($to, $tz)->endOfDay()->utc()])
                    ->with(['customer:id,name', 'equipment:id,asset_code,name', 'assignedTechnician:id,name'])->orderBy('reported_at')->get()
                    ->map(fn ($c) => [$c->complaint_no, $c->reported_at?->setTimezone($tz)->format('d-m-Y H:i'), $c->customer?->name, $c->equipment ? $c->equipment->asset_code.' '.$c->equipment->name : '',
                        $c->priority, $c->source, $c->amc_coverage, $c->warranty_coverage, $c->is_chargeable ? 'Yes' : 'No', $c->assignedTechnician?->name, $c->status,
                        $c->expected_resolution_at?->setTimezone($tz)->format('d-m-Y H:i'), $c->resolved_at?->setTimezone($tz)->format('d-m-Y H:i'),
                        $c->resolved_at && $c->expected_resolution_at ? ($c->resolved_at->lte($c->expected_resolution_at) ? 'Yes' : 'No') : ''])],
            'invoices' => [['Invoice no', 'Date', 'Customer', 'GSTIN', 'Place of supply', 'Taxable', 'CGST', 'SGST', 'IGST', 'Total', 'Paid', 'Balance', 'Due', 'Status'],
                $range($this->branches->scope(CustomerInvoice::query()), 'invoice_date')->with('customer:id,name,gstin')->orderBy('invoice_date')->orderBy('id')->get()
                    ->map(fn ($i) => [$i->invoice_no, $d($i->invoice_date), $i->customer?->name, $i->customer?->gstin, $i->place_of_supply, (float) $i->taxable_amount, (float) $i->cgst,
                        (float) $i->sgst, (float) $i->igst, (float) $i->total_amount, (float) $i->amount_paid, (float) $i->balance, $d($i->due_date), $i->status])],
            'payments' => [['Receipt no', 'Date', 'Customer', 'Amount', 'Mode', 'Reference', 'Invoice', 'Contract', 'Status'],
                $range($this->branches->scope(CustomerPayment::query()), 'payment_date')->with(['customer:id,name', 'customerInvoice:id,invoice_no', 'amcContract:id,contract_no'])->orderBy('payment_date')->get()
                    ->map(fn ($p) => [$p->receipt_no, $d($p->payment_date), $p->customer?->name, (float) $p->amount, $p->mode, $p->transaction_reference ?: $p->cheque_no,
                        $p->customerInvoice?->invoice_no, $p->amcContract?->contract_no, $p->status])],
            'outstanding' => [['Invoice no', 'Date', 'Due', 'Days overdue', 'Customer', 'Mobile', 'Total', 'Paid', 'Balance'],
                $this->branches->scope(CustomerInvoice::query())->whereIn('status', ['issued', 'partially_paid'])->with('customer:id,name,mobile')->orderBy('due_date')->get()
                    ->map(fn ($i) => [$i->invoice_no, $d($i->invoice_date), $d($i->due_date), $i->due_date ? max(0, (int) $i->due_date->diffInDays(now(), false)) : 0,
                        $i->customer?->name, $i->customer?->mobile, (float) $i->total_amount, (float) $i->amount_paid, (float) $i->balance])],
        };
    }
}
