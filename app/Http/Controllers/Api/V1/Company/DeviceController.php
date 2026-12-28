<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\DeviceToken;
use App\Services\Notifications\PushService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Mobile app device registration for push notifications — /api/v1/devices */
class DeviceController extends Controller
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function store(Request $request, PushService $push): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'min:20', 'max:255'], 'platform' => ['required', Rule::in(['android', 'ios', 'web'])]]);
        // A token belongs to one phone: move it to whoever is signed in now.
        DeviceToken::where('token', $d['token'])->delete();
        DeviceToken::create(['token' => $d['token'], 'platform' => $d['platform'], 'user_id' => $this->tenant->user()->id,
            'company_id' => $this->tenant->companyId(), 'last_seen_at' => now()]);

        return ApiResponse::ok(['push_enabled' => $push->enabled()], 'Device registered.');
    }

    public function destroy(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:255']]);
        DeviceToken::where('token', $d['token'])->where('user_id', $this->tenant->user()->id)->delete();

        return ApiResponse::ok(null, 'Device removed.');
    }

    /** Public: version gate and server features for the app's start screen. */
    public function appConfig(PushService $push): JsonResponse
    {
        return ApiResponse::ok([
            'app' => config('app.name'), 'api_version' => 'v1',
            'min_version' => (string) config('apollo.mobile.min_version'), 'latest_version' => (string) config('apollo.mobile.latest_version'),
            'update_url' => config('apollo.mobile.update_url'), 'push_enabled' => $push->enabled(),
        ]);
    }
}
