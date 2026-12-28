<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ImportJob;
use App\Services\Imports\ImportDefinitions;
use App\Services\Imports\ImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Excel data import — /api/v1/imports */
class ImportController extends Controller
{
    public function __construct(private readonly ImportService $imports) {}

    public function index(): JsonResponse
    {
        $page = ImportJob::with('user:id,name')->latest('id')->paginate($this->perPage());

        return ApiResponse::paginated($page, fn (ImportJob $j) => $this->row($j));
    }

    public function types(): JsonResponse
    {
        return ApiResponse::ok(collect(ImportDefinitions::TYPES)->map(fn ($t) => [
            'type' => $t,
            'label' => ImportDefinitions::LABELS[$t],
            'columns' => collect(ImportDefinitions::columns($t))->map(fn ($c, $k) => ['key' => $k, 'label' => $c[0], 'required' => $c[1], 'note' => $c[3]])->values(),
        ]));
    }

    public function template(string $type): Response
    {
        abort_unless(in_array($type, ImportDefinitions::TYPES, true), 404);

        return $this->imports->template($type);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'type' => ['required', Rule::in(ImportDefinitions::TYPES)],
            'duplicate_strategy' => ['nullable', Rule::in(['skip', 'update'])],
            'file' => ['required', 'file', 'max:10240', 'extensions:xlsx,xls,csv'],
        ], ['file.extensions' => 'Upload an Excel file (.xlsx) based on the template.']);
        $job = $this->imports->upload($request->file('file'), $d['type'], $d['duplicate_strategy'] ?? 'skip');

        return ApiResponse::created($this->row($job) + ['rows' => $this->imports->preview($job)], 'File checked. Review the rows, then confirm the import.');
    }

    public function show(int $id): JsonResponse
    {
        $job = ImportJob::with('user:id,name')->findOrFail($id);

        return ApiResponse::ok($this->row($job) + ['rows' => $this->imports->preview($job)]);
    }

    public function confirm(int $id): JsonResponse
    {
        $job = $this->imports->confirm(ImportJob::findOrFail($id));
        $s = $job->summary ?? [];

        return ApiResponse::ok($this->row($job->load('user:id,name')) + ['rows' => $this->imports->preview($job)],
            sprintf('Import finished: %d created, %d updated, %d with problems.', $s['created'] ?? 0, $s['updated'] ?? 0, $s['failed'] ?? 0));
    }

    public function errors(int $id): Response
    {
        return $this->imports->errorReport(ImportJob::findOrFail($id));
    }

    private function row(ImportJob $j): array
    {
        return [
            'id' => $j->id,
            'type' => $j->type,
            'type_label' => ImportDefinitions::LABELS[$j->type] ?? $j->type,
            'original_filename' => $j->original_filename,
            'status' => $j->status,
            'duplicate_strategy' => $j->duplicate_strategy,
            'total_rows' => $j->total_rows,
            'valid_rows' => $j->valid_rows,
            'invalid_rows' => $j->invalid_rows,
            'imported_rows' => $j->imported_rows,
            'summary' => $j->summary,
            'user' => $j->user?->name,
            'created_at' => $j->created_at?->toIso8601String(),
            'finished_at' => $j->finished_at?->toIso8601String(),
        ];
    }
}
