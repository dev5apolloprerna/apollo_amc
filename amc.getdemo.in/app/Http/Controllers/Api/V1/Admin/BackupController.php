<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Audit\AuditLogger;
use App\Services\Ops\BackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Super Admin: list, run and download backups — /api/v1/admin/backups */
class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backups, private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        return ApiResponse::ok(['backups' => $this->backups->list(), 'keep_days' => (int) config('apollo.backup.keep_days'), 'disk' => config('apollo.backup.disk')]);
    }

    public function store(): JsonResponse
    {
        @set_time_limit(1800);
        try {
            $r = $this->backups->run();
        } catch (\Throwable $e) {
            report($e);

            return ApiResponse::error('Backup failed: '.$e->getMessage(), 500);
        }
        $this->audit->record('platform.backup.created', null, ['company_id' => null, 'new' => $r]);

        return ApiResponse::created($r, 'Backup created.');
    }

    public function download(string $name): StreamedResponse
    {
        $path = $this->backups->path($name);
        abort_unless($path, 404);
        $this->audit->record('platform.backup.downloaded', null, ['company_id' => null, 'new' => ['name' => $name]]);

        return Storage::disk((string) config('apollo.backup.disk', 'local'))->download($path, $name);
    }
}
