<?php

namespace App\Services\Imports;

use App\Exceptions\ApiException;
use App\Models\AmcType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\ImportJob;
use App\Services\Amc\AmcContractService;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\SubscriptionService;
use App\Services\Customers\CustomerService;
use App\Services\Equipment\EquipmentService;
use App\Support\Tenancy\TenantContext;
use DateTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Excel import: Download template → Upload → Validate → Preview → Confirm → Summary.
 * Every row is validated against the same rules as the screens (tenant-scoped
 * lookups only, so data can never link to another company). Up to 5,000 rows per file.
 */
class ImportService
{
    public const MAX_ROWS = 5000;

    public const PREVIEW_ROWS = 200;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SubscriptionService $subs,
        private readonly CustomerService $customers,
        private readonly EquipmentService $equipment,
        private readonly AmcContractService $contracts,
        private readonly AuditLogger $audit,
    ) {}

    // ------------------------------------------------------------------ templates

    public function template(string $type): BinaryFileResponse
    {
        $cols = ImportDefinitions::columns($type);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Data');
        $c = 1;
        foreach ($cols as [$label, $required, $example]) {
            $sheet->setCellValueExplicit([$c, 1], $label.($required ? ' *' : ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([$c, 2], (string) $example, DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
            $c++;
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('173B70');
        $sheet->getStyle("A2:{$last}2")->getFont()->setItalic(true)->getColor()->setRGB('848EA2');
        $sheet->freezePane('A2');

        $help = $book->createSheet()->setTitle('Instructions');
        $help->fromArray([['Column', 'Required', 'Notes']], null, 'A1');
        $r = 2;
        foreach ($cols as [$label, $required, , $note]) {
            $help->fromArray([[$label, $required ? 'Yes' : 'No', $note]], null, "A{$r}");
            $r++;
        }
        $r++;
        $help->setCellValue("A{$r}", 'Row 2 of the Data sheet is an example — replace or delete it. Dates: DD/MM/YYYY. Max '.self::MAX_ROWS.' rows.');
        if ($type === 'equipment') {
            $help->setCellValue('E1', 'Your equipment types');
            foreach (EquipmentCategory::where('status', 'active')->orderBy('name')->pluck('name')->values() as $i => $n) {
                $help->setCellValueExplicit('E'.($i + 2), $n, DataType::TYPE_STRING);
            }
        }
        if ($type === 'amc_contracts') {
            $help->setCellValue('E1', 'Your AMC type codes');
            foreach (AmcType::where('is_active', true)->orderBy('code')->get(['code', 'name'])->values() as $i => $t) {
                $help->setCellValueExplicit('E'.($i + 2), "{$t->code} — {$t->name}", DataType::TYPE_STRING);
            }
        }
        foreach (['A', 'B', 'C', 'E'] as $col) {
            $help->getColumnDimension($col)->setAutoSize(true);
        }
        $help->getStyle('A1:E1')->getFont()->setBold(true);
        $book->setActiveSheetIndex(0);

        return $this->download($book, "apollo-amc-{$type}-template.xlsx");
    }

    // ------------------------------------------------------------------ upload + validate

    public function upload(UploadedFile $file, string $type, string $strategy): ImportJob
    {
        $company = $this->tenant->company();
        $path = $file->storeAs('imports/'.$company->public_id, Str::lower((string) Str::ulid()).'.'.strtolower($file->getClientOriginalExtension() ?: 'xlsx'), 'local');

        $job = ImportJob::create([
            'user_id' => $this->tenant->user()?->id,
            'type' => $type,
            'original_filename' => Str::limit($file->getClientOriginalName(), 250, ''),
            'disk' => 'local',
            'path' => $path,
            'status' => 'validating',
            'duplicate_strategy' => $strategy,
            'started_at' => now(),
        ]);

        try {
            [$headers, $rows] = $this->read(Storage::disk('local')->path($path), $type);
            $results = $this->validateRows($type, $rows, $strategy);
        } catch (ApiException $e) {
            $job->forceFill(['status' => 'failed', 'summary' => ['message' => $e->getMessage()], 'finished_at' => now()])->save();
            throw $e;
        }

        Storage::disk('local')->put($this->rowsPath($job), json_encode(['headers' => $headers, 'rows' => $results]));
        $counts = $this->counts($results);
        $job->forceFill([
            'status' => 'validated',
            'total_rows' => count($results),
            'valid_rows' => $counts['create'] + $counts['update'],
            'invalid_rows' => $counts['error'],
            'summary' => ['counts' => $counts],
        ])->save();

        return $job;
    }

    /** @return array{0:list<string>,1:list<array{row:int,values:array<string,mixed>,raw:array}>} */
    private function read(string $fullPath, string $type): array
    {
        try {
            $book = IOFactory::load($fullPath);
        } catch (Throwable) {
            throw ApiException::validation(['file' => ['The file could not be read. Upload the Excel template (.xlsx).']]);
        }
        $data = $book->getSheet(0)->toArray(null, true, false, false);
        if (count($data) < 2) {
            throw ApiException::validation(['file' => ['The file has no data rows.']]);
        }
        $map = ImportDefinitions::headerMap($type);
        $headers = array_map(fn ($h) => trim((string) $h), $data[0]);
        $index = [];
        foreach ($headers as $i => $h) {
            if (isset($map[ImportDefinitions::normalizeHeader($h)])) {
                $index[$i] = $map[ImportDefinitions::normalizeHeader($h)];
            }
        }
        $missing = [];
        foreach (ImportDefinitions::columns($type) as $key => [$label, $required]) {
            if ($required && ! in_array($key, $index, true) && ! ($type !== 'customers' && in_array($key, ['customer_code', 'customer_mobile'], true))) {
                $missing[] = $label;
            }
        }
        if ($missing) {
            throw ApiException::validation(['file' => ['Missing columns: '.implode(', ', $missing).'. Use the template for this import type.']]);
        }

        $rows = [];
        foreach (array_slice($data, 1) as $n => $raw) {
            if (count(array_filter($raw, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }
            $values = [];
            foreach ($index as $i => $key) {
                $v = $raw[$i] ?? null;
                $values[$key] = is_string($v) ? trim($v) : $v;
            }
            $rows[] = ['row' => $n + 2, 'values' => $values, 'raw' => array_map(fn ($v) => $v === null ? '' : (string) $v, $raw)];
        }
        if (count($rows) > self::MAX_ROWS) {
            throw ApiException::validation(['file' => ['Too many rows ('.count($rows).'). Split the file into parts of '.self::MAX_ROWS.' rows.']]);
        }
        if ($rows === []) {
            throw ApiException::validation(['file' => ['The file has no data rows.']]);
        }

        return [$headers, $rows];
    }

    private function validateRows(string $type, array $rows, string $strategy): array
    {
        $ctx = $this->lookups($type);
        $seen = [];
        $out = [];
        foreach ($rows as $r) {
            $res = match ($type) {
                'customers' => $this->checkCustomer($r['values'], $ctx, $strategy, $seen),
                'customer_locations' => $this->checkLocation($r['values'], $ctx, $strategy, $seen),
                'equipment' => $this->checkEquipment($r['values'], $ctx, $strategy, $seen),
                'amc_contracts' => $this->checkContract($r['values'], $ctx),
            };
            $out[] = ['row' => $r['row'], 'raw' => $r['raw'], 'values' => $r['values']] + $res;
        }

        // Plan capacity: rows beyond the remaining limit are rejected up front.
        $limitKey = ['customers' => 'customers', 'equipment' => 'equipment', 'amc_contracts' => 'active_amcs'][$type] ?? null;
        if ($limitKey) {
            $sub = $this->subs->current($this->tenant->company());
            $limit = $this->subs->limits($sub)[$limitKey] ?? -1;
            if ($limit >= 0) {
                $left = max(0, $limit - ($this->subs->usage($this->tenant->company())[$limitKey] ?? 0));
                foreach ($out as &$o) {
                    $counts = $o['action'] === 'create' && ($type !== 'amc_contracts' || ($o['data']['activate'] ?? false));
                    if ($counts) {
                        if ($left <= 0) {
                            $o['action'] = 'error';
                            $o['errors'][] = "Plan limit reached ({$limit} {$limitKey}). Upgrade your plan to import more.";
                        } else {
                            $left--;
                        }
                    }
                }
                unset($o);
            }
        }

        return $out;
    }

    private function lookups(string $type): array
    {
        $ctx = [
            'branches' => Branch::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtoupper($code) => $id])->all(),
            'categories' => EquipmentCategory::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [Str::lower($n) => $id])->all(),
            'amc_types' => AmcType::where('is_active', true)->pluck('id', 'code')->mapWithKeys(fn ($id, $c) => [strtoupper($c) => $id])->all(),
            'customers_by_code' => [],
            'customers_by_mobile' => [],
        ];
        if ($type !== 'customers') {
            foreach (Customer::where('status', '!=', 'archived')->get(['id', 'customer_code', 'mobile']) as $c) {
                $ctx['customers_by_code'][strtoupper($c->customer_code)] = $c->id;
                $ctx['customers_by_mobile'][$c->mobile] ??= $c->id;
            }
        } else {
            $ctx['customers_by_mobile'] = Customer::pluck('id', 'mobile')->all();
        }

        return $ctx;
    }

    // ------------------------------------------------------------------ per-type row checks

    private function checkCustomer(array $v, array $ctx, string $strategy, array &$seen): array
    {
        $state = (string) ($v['state'] ?? '');
        $d = [
            'type' => Str::lower((string) ($v['customer_type'] ?? '')) ?: 'business',
            'name' => $this->str($v['customer_name'] ?? null),
            'company_name' => $this->str($v['company_name'] ?? null),
            'contact_person' => $this->str($v['contact_person'] ?? null),
            'mobile' => $this->digits($v['mobile'] ?? null),
            'alternate_mobile' => $this->digits($v['alternate_mobile'] ?? null),
            'email' => $this->str($v['email'] ?? null) ? Str::lower($this->str($v['email'])) : null,
            'gstin' => $this->str($v['gstin'] ?? null) ? Str::upper($this->str($v['gstin'])) : null,
            'billing_address' => ['line1' => $this->str($v['address_line1'] ?? null), 'line2' => $this->str($v['address_line2'] ?? null)],
            'city' => $this->str($v['city'] ?? null),
            'state' => $state ?: null,
            'state_code' => ImportDefinitions::STATE_CODES[Str::lower($state)] ?? null,
            'pincode' => $this->digits($v['pincode'] ?? null),
            'notes' => $this->str($v['notes'] ?? null),
        ];
        $errors = $this->validate($d, [
            'type' => [Rule::in(['individual', 'business'])],
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'alternate_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
        ]);
        if ($state !== '' && ! $d['state_code']) {
            $errors[] = "Unknown state \"{$state}\". Use the full state name.";
        }
        $branch = $this->str($v['branch_code'] ?? null);
        if ($branch) {
            $d['branch_id'] = $ctx['branches'][strtoupper($branch)] ?? null;
            if (! $d['branch_id']) {
                $errors[] = "Branch code \"{$branch}\" not found.";
            }
        }
        if ($d['mobile'] && isset($seen[$d['mobile']])) {
            $errors[] = 'Duplicate mobile number in this file.';
        }
        if ($d['mobile']) {
            $seen[$d['mobile']] = true;
        }

        return $this->decide($errors, $d, $ctx['customers_by_mobile'][$d['mobile']] ?? null, $strategy, 'A customer with this mobile already exists');
    }

    private function checkLocation(array $v, array $ctx, string $strategy, array &$seen): array
    {
        $errors = [];
        $customerId = $this->customerRef($v, $ctx, $errors);
        $state = (string) ($v['state'] ?? '');
        $d = [
            'customer_id' => $customerId,
            'name' => $this->str($v['location_name'] ?? null),
            'address_line1' => $this->str($v['address_line1'] ?? null),
            'address_line2' => $this->str($v['address_line2'] ?? null),
            'city' => $this->str($v['city'] ?? null),
            'state' => $state ?: null,
            'state_code' => ImportDefinitions::STATE_CODES[Str::lower($state)] ?? null,
            'pincode' => $this->digits($v['pincode'] ?? null),
            'contact_person' => $this->str($v['contact_person'] ?? null),
            'contact_phone' => $this->digits($v['contact_phone'] ?? null),
        ];
        $errors = array_merge($errors, $this->validate($d, [
            'name' => ['required', 'string', 'max:150'], 'address_line1' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'], 'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
        ]));
        $existing = null;
        if ($customerId && $d['name']) {
            $k = $customerId.'|'.Str::lower($d['name']);
            if (isset($seen[$k])) {
                $errors[] = 'Duplicate location for this customer in the file.';
            }
            $seen[$k] = true;
            $existing = CustomerLocation::where('customer_id', $customerId)->where('name', $d['name'])->value('id');
        }

        return $this->decide($errors, $d, $existing, $strategy, 'This customer already has a location with this name');
    }

    private function checkEquipment(array $v, array $ctx, string $strategy, array &$seen): array
    {
        $errors = [];
        $customerId = $this->customerRef($v, $ctx, $errors);
        $d = [
            'customer_id' => $customerId,
            'name' => $this->str($v['equipment_name'] ?? null),
            'brand' => $this->str($v['brand'] ?? null),
            'model_no' => $this->str($v['model_no'] ?? null),
            'serial_no' => $this->str($v['serial_no'] ?? null),
            'quantity' => $this->str($v['quantity'] ?? null) !== null ? (int) $v['quantity'] : 1,
            'installation_date' => $this->date($v['installation_date'] ?? null, 'Installation date', $errors),
            'purchase_date' => $this->date($v['purchase_date'] ?? null, 'Purchase date', $errors),
            'warranty_start' => $this->date($v['warranty_start'] ?? null, 'Warranty start', $errors),
            'warranty_expiry' => $this->date($v['warranty_expiry'] ?? null, 'Warranty expiry', $errors),
            'notes' => $this->str($v['notes'] ?? null),
            '_import' => true,
        ];
        $type = $this->str($v['equipment_type'] ?? null);
        $d['category_id'] = $type ? ($ctx['categories'][Str::lower($type)] ?? null) : null;
        if ($type && ! $d['category_id']) {
            $errors[] = "Equipment type \"{$type}\" not found. Create it in Settings → Equipment types first.";
        } elseif (! $type) {
            $errors[] = 'Equipment type is required.';
        }
        $loc = $this->str($v['location_name'] ?? null);
        if ($loc && $customerId) {
            $d['location_id'] = CustomerLocation::where('customer_id', $customerId)->where('name', $loc)->value('id');
            if (! $d['location_id']) {
                $errors[] = "Location \"{$loc}\" not found for this customer.";
            }
        }
        $errors = array_merge($errors, $this->validate($d, ['name' => ['required', 'string', 'max:150'], 'quantity' => ['integer', 'min:1']]));
        if ($d['warranty_start'] && $d['warranty_expiry'] && $d['warranty_expiry'] < $d['warranty_start']) {
            $errors[] = 'Warranty expiry is before warranty start.';
        }
        $existing = null;
        if ($customerId && $d['serial_no']) {
            $k = $customerId.'|'.Str::lower($d['serial_no']);
            if (isset($seen[$k])) {
                $errors[] = 'Duplicate serial number for this customer in the file.';
            }
            $seen[$k] = true;
            $existing = Equipment::where('customer_id', $customerId)->where('serial_no', $d['serial_no'])->value('id');
        }

        return $this->decide($errors, $d, $existing, $strategy, 'Equipment with this serial number already exists for the customer');
    }

    private function checkContract(array $v, array $ctx): array
    {
        $errors = [];
        $customerId = $this->customerRef($v, $ctx, $errors);
        $code = strtoupper((string) $this->str($v['amc_type_code'] ?? null));
        $d = [
            'customer_id' => $customerId,
            'amc_type_id' => $ctx['amc_types'][$code] ?? null,
            'start_date' => $this->date($v['start_date'] ?? null, 'Start date', $errors),
            'end_date' => $this->date($v['end_date'] ?? null, 'End date', $errors),
            'contract_value' => $this->str($v['contract_value'] ?? null),
            'discount' => $this->str($v['discount'] ?? null) ?? '0',
            'gst_treatment' => Str::lower((string) $this->str($v['gst_treatment'] ?? null)) ?: 'exclusive',
            'tax_rate' => $this->str($v['tax_rate'] ?? null) ?? '18',
            'service_frequency' => Str::lower((string) $this->str($v['service_frequency'] ?? null)) ?: 'quarterly',
            'preventive_visits' => $this->str($v['preventive_visits'] ?? null) !== null ? (int) $v['preventive_visits'] : 4,
            'parts_coverage' => 'excluded',
            'payment_terms' => $this->str($v['payment_terms'] ?? null),
            'notes' => $this->str($v['notes'] ?? null),
            'activate' => Str::lower((string) $this->str($v['status'] ?? null)) === 'active',
        ];
        if (! $d['amc_type_id']) {
            $errors[] = $code ? "AMC type code \"{$code}\" not found." : 'AMC type code is required.';
        }
        $errors = array_merge($errors, $this->validate($d, [
            'start_date' => ['required'], 'end_date' => ['required'],
            'contract_value' => ['required', 'numeric', 'min:0'], 'discount' => ['numeric', 'min:0'],
            'gst_treatment' => [Rule::in(['exclusive', 'inclusive', 'exempt'])], 'tax_rate' => ['numeric', 'min:0', 'max:28'],
            'service_frequency' => [Rule::in(['weekly', 'monthly', 'bi_monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'])],
            'preventive_visits' => ['integer', 'min:0', 'max:366'],
        ]));
        if ($d['start_date'] && $d['end_date'] && $d['end_date'] < $d['start_date']) {
            $errors[] = 'End date is before start date.';
        }
        $d['equipment'] = [];
        $refs = array_filter(array_map('trim', explode(',', (string) ($v['equipment_serials'] ?? ''))));
        if ($refs === []) {
            $errors[] = 'List at least one equipment serial number or asset code.';
        } elseif ($customerId) {
            foreach ($refs as $ref) {
                $id = Equipment::where('customer_id', $customerId)->where(fn ($q) => $q->where('serial_no', $ref)->orWhere('asset_code', $ref))->value('id');
                $id ? $d['equipment'][] = ['equipment_id' => $id] : $errors[] = "Equipment \"{$ref}\" not found for this customer.";
            }
            if ($d['equipment'] && $d['start_date'] && $d['end_date'] && $d['activate']) {
                $ov = $this->contracts->overlaps(array_column($d['equipment'], 'equipment_id'), $d['start_date'], $d['end_date']);
                foreach ($ov as $o) {
                    $errors[] = "{$o['equipment']} is already covered by {$o['contract_no']}.";
                }
            }
        }

        return $errors ? ['action' => 'error', 'errors' => $errors, 'data' => $d] : ['action' => 'create', 'errors' => [], 'data' => $d];
    }

    // ------------------------------------------------------------------ confirm (execute)

    public function confirm(ImportJob $job): ImportJob
    {
        if ($job->status !== 'validated') {
            throw ApiException::conflict('This import has already been processed.');
        }
        $job->forceFill(['status' => 'importing'])->save();
        $payload = json_decode((string) Storage::disk('local')->get($this->rowsPath($job)), true);
        $rows = $payload['rows'] ?? [];
        $imported = 0;
        $updated = 0;

        foreach ($rows as &$r) {
            if (! in_array($r['action'], ['create', 'update'], true)) {
                continue;
            }
            try {
                $this->execute($job->type, $r);
                $r['action'] === 'update' ? $updated++ : $imported++;
                $r['result'] = 'done';
            } catch (ApiException $e) {
                $r['result'] = 'failed';
                $r['errors'] = array_merge([$e->getMessage()], $this->flatten($e->errors));
            } catch (ValidationException $e) {
                $r['result'] = 'failed';
                $r['errors'] = $this->flatten($e->errors());
            } catch (Throwable $e) {
                report($e);
                $r['result'] = 'failed';
                $r['errors'] = ['Could not import this row: '.Str::limit($e->getMessage(), 200)];
            }
        }
        unset($r);

        Storage::disk('local')->put($this->rowsPath($job), json_encode(['headers' => $payload['headers'] ?? [], 'rows' => $rows]));
        $failed = count(array_filter($rows, fn ($r) => ($r['result'] ?? null) === 'failed' || $r['action'] === 'error'));
        $counts = $this->counts($rows);
        $job->forceFill([
            'status' => 'completed',
            'imported_rows' => $imported + $updated,
            'invalid_rows' => $failed,
            'finished_at' => now(),
            'summary' => ['counts' => $counts, 'created' => $imported, 'updated' => $updated, 'failed' => $failed],
        ])->save();
        $this->audit->record('import.completed', $job, ['new' => ['type' => $job->type, 'created' => $imported, 'updated' => $updated, 'failed' => $failed]]);

        return $job;
    }

    private function execute(string $type, array $r): void
    {
        $d = $r['data'];
        switch ($type) {
            case 'customers':
                if (empty($d['billing_address']['line1']) && empty($d['billing_address']['line2'])) {
                    unset($d['billing_address']);
                }
                $r['action'] === 'update'
                    ? $this->customers->update(Customer::findOrFail($r['existing_id']), array_filter($d, fn ($v) => $v !== null && $v !== ''))
                    : $this->customers->create($d, true);
                break;
            case 'customer_locations':
                $customer = Customer::findOrFail($d['customer_id']);
                $loc = $r['action'] === 'update' ? CustomerLocation::findOrFail($r['existing_id']) : null;
                $this->customers->saveLocation($customer, $d + ['is_primary' => (bool) $loc?->is_primary], $loc);
                break;
            case 'equipment':
                $r['action'] === 'update'
                    ? $this->equipment->update(Equipment::findOrFail($r['existing_id']), array_filter($d, fn ($v) => $v !== null && $v !== ''))
                    : $this->equipment->create($d);
                break;
            case 'amc_contracts':
                $activate = (bool) ($d['activate'] ?? false);
                unset($d['activate']);
                $contract = $this->contracts->create($d);
                if ($activate) {
                    $this->contracts->activate($contract);
                }
                break;
        }
    }

    // ------------------------------------------------------------------ reports

    public function preview(ImportJob $job): array
    {
        $payload = Storage::disk('local')->exists($this->rowsPath($job))
            ? json_decode((string) Storage::disk('local')->get($this->rowsPath($job)), true) : ['rows' => []];
        $rows = $payload['rows'] ?? [];
        usort($rows, fn ($a, $b) => (($a['action'] === 'error' || ($a['result'] ?? '') === 'failed') ? 0 : 1) <=> (($b['action'] === 'error' || ($b['result'] ?? '') === 'failed') ? 0 : 1) ?: $a['row'] <=> $b['row']);

        return array_map(fn ($r) => [
            'row' => $r['row'], 'action' => $r['action'], 'result' => $r['result'] ?? null, 'errors' => $r['errors'] ?? [],
            'values' => array_map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v), $r['values'] ?? []),
        ], array_slice($rows, 0, self::PREVIEW_ROWS));
    }

    public function errorReport(ImportJob $job): BinaryFileResponse
    {
        $payload = json_decode((string) Storage::disk('local')->get($this->rowsPath($job)), true);
        $headers = array_merge(['Row', 'Problem'], $payload['headers'] ?? []);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Errors');
        foreach ($headers as $i => $h) {
            $sheet->setCellValueExplicit([$i + 1, 1], $this->safe((string) $h), DataType::TYPE_STRING);
        }
        $line = 2;
        foreach ($payload['rows'] ?? [] as $r) {
            if ($r['action'] !== 'error' && ($r['result'] ?? null) !== 'failed') {
                continue;
            }
            $cells = array_merge([(string) $r['row'], implode(' | ', $r['errors'] ?? [])], $r['raw'] ?? []);
            foreach ($cells as $i => $v) {
                $sheet->setCellValueExplicit([$i + 1, $line], $this->safe((string) $v), DataType::TYPE_STRING);
            }
            $line++;
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getStyle('B2:B'.max(2, $line))->getFont()->getColor()->setRGB('DC2626');
        $sheet->getColumnDimension('B')->setWidth(60);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$last}".max(1, $line - 1));

        return $this->download($book, "import-{$job->id}-errors.xlsx");
    }

    // ------------------------------------------------------------------ helpers

    private function decide(array $errors, array $d, ?int $existingId, string $strategy, string $dupMessage): array
    {
        if ($errors) {
            return ['action' => 'error', 'errors' => array_values(array_unique($errors)), 'data' => $d, 'existing_id' => $existingId];
        }
        if ($existingId) {
            return $strategy === 'update'
                ? ['action' => 'update', 'errors' => [], 'data' => $d, 'existing_id' => $existingId]
                : ['action' => 'skip', 'errors' => [$dupMessage.' — skipped.'], 'data' => $d, 'existing_id' => $existingId];
        }

        return ['action' => 'create', 'errors' => [], 'data' => $d, 'existing_id' => null];
    }

    private function customerRef(array $v, array $ctx, array &$errors): ?int
    {
        $code = strtoupper((string) $this->str($v['customer_code'] ?? null));
        $mobile = $this->digits($v['customer_mobile'] ?? null);
        $id = ($code !== '' ? ($ctx['customers_by_code'][$code] ?? null) : null) ?? ($mobile ? ($ctx['customers_by_mobile'][$mobile] ?? null) : null);
        if (! $id) {
            $errors[] = $code === '' && ! $mobile ? 'Customer code or customer mobile is required.' : 'Customer not found (code '.($code ?: '—').', mobile '.($mobile ?: '—').').';
        }

        return $id;
    }

    /** Error bags (field => list, possibly nested arrays) → flat list of strings. */
    private function flatten(array $errors): array
    {
        $out = [];
        array_walk_recursive($errors, function ($v, $k) use (&$out) {
            $out[] = is_string($k) && ! is_numeric($k) && in_array($k, ['equipment', 'contract_no'], true) ? "{$k}: {$v}" : (string) $v;
        });

        return array_values(array_unique($out));
    }

    private function validate(array $data, array $rules): array
    {
        $v = Validator::make($data, $rules);

        return $v->fails() ? $v->errors()->all() : [];
    }

    private function str(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = trim(is_float($v) && floor($v) == $v ? number_format($v, 0, '.', '') : (string) $v);

        return $s === '' ? null : $s;
    }

    private function digits(mixed $v): ?string
    {
        $s = $this->str($v);
        if ($s === null) {
            return null;
        }
        $d = preg_replace('/\D/', '', $s);
        if (strlen($d) === 12 && str_starts_with($d, '91')) {
            $d = substr($d, 2);
        }

        return $d === '' ? null : $d;
    }

    private function date(mixed $v, string $label, array &$errors): ?string
    {
        if ($v === null || (is_string($v) && trim($v) === '')) {
            return null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y', 'd/m/y', 'Y/m/d', 'd M Y', 'd-M-Y'] as $f) {
            $dt = DateTime::createFromFormat('!'.$f, (string) $v);
            if ($dt && $dt->format($f) === (string) $v) {
                return $dt->format('Y-m-d');
            }
        }
        $errors[] = "{$label} \"{$v}\" is not a valid date (use DD/MM/YYYY).";

        return null;
    }

    private function counts(array $rows): array
    {
        $c = ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
        foreach ($rows as $r) {
            $c[$r['action']] = ($c[$r['action']] ?? 0) + 1;
        }

        return $c;
    }

    private function rowsPath(ImportJob $job): string
    {
        return $job->path.'.rows.json';
    }

    /** Neutralise spreadsheet formula injection in exported user data. */
    private function safe(string $v): string
    {
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    private function download(Spreadsheet $book, string $name): BinaryFileResponse
    {
        $tmp = tempnam(sys_get_temp_dir(), 'amc').'.xlsx';
        (new Xlsx($book))->save($tmp);

        return response()->download($tmp, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
