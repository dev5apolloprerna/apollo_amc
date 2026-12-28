<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Reports\ReportService;
use App\Services\Service\WorkScope;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Reports — /api/v1/reports */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports, private readonly WorkScope $scope, private readonly TenantContext $tenant) {}

    public function summary(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);

        return ApiResponse::ok($this->reports->summary($from, $to, $this->scope->can('reports.financial')) + [
            'exports' => collect(ReportService::EXPORTS)->filter(fn ($l, $k) => $this->scope->can('reports.financial') || ! in_array($k, ReportService::FINANCIAL_EXPORTS, true))
                ->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values(),
            'can_export' => $this->scope->can('reports.export'),
        ]);
    }

    public function export(Request $request, string $key): BinaryFileResponse|JsonResponse
    {
        $request->merge(['key' => $key])->validate(['key' => [Rule::in(array_keys(ReportService::EXPORTS))]]);
        if (in_array($key, ReportService::FINANCIAL_EXPORTS, true) && ! $this->scope->can('reports.financial')) {
            return ApiResponse::error('You do not have access to financial reports.', 403);
        }
        [$from, $to] = $this->period($request);
        $path = $this->reports->export($key, $from, $to);

        return response()->download($path, "{$key}-{$from}-to-{$to}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /** @return array{0:string,1:string} Default: this financial year to date. */
    private function period(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $co = $this->tenant->company();
        $now = CarbonImmutable::now($co->timezone);
        $fyStart = (int) ($co->fy_start_month ?: 4);
        $start = $now->month >= $fyStart ? $now->setDate($now->year, $fyStart, 1) : $now->setDate($now->year - 1, $fyStart, 1);
        $from = $request->date('from')?->toDateString() ?? $start->toDateString();
        $to = $request->date('to')?->toDateString() ?? $now->toDateString();
        if (CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) > 731) {
            abort(response()->json(['success' => false, 'message' => 'Choose a period of up to two years.', 'errors' => ['from' => ['Choose a period of up to two years.']]], 422));
        }

        return [$from, $to];
    }
}
