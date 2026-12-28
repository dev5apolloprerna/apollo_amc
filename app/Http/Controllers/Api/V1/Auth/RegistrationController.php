<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\RegisterCompanyRequest;
use App\Http\Responses\ApiResponse;
use App\Models\IndustryTemplate;
use App\Models\User;
use App\Services\Auth\AccountRecoveryService;
use App\Services\Onboarding\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registration) {}

    /** GET /api/v1/public/registration-options */
    public function options(): JsonResponse
    {
        return ApiResponse::ok([
            'industries' => IndustryTemplate::where('is_active', true)->orderBy('sort_order')->get(['code', 'name', 'equipment_categories'])
                ->map(fn ($t) => ['code' => $t->code, 'name' => $t->name, 'categories' => $t->equipment_categories]),
            'ranges' => RegisterCompanyRequest::RANGES,
        ]);
    }

    /** POST /api/v1/auth/register */
    public function register(RegisterCompanyRequest $request): JsonResponse
    {
        $result = $this->registration->register($request->validated());

        return ApiResponse::created([
            'email' => $result['user']->email,
            'company' => $result['company']->name,
            'verification_required' => true,
            // Local development only: lets you verify without a mail server.
            'dev_verification_url' => app()->environment('local') ? $result['verification_url'] : null,
        ], 'Account created. Check your email to verify your address and start your 7-day free trial.');
    }

    /** POST /api/v1/auth/resend-verification-email (public, no account enumeration) */
    public function resend(Request $request, AccountRecoveryService $recovery): JsonResponse
    {
        $request->validate(['email' => ['required', 'email:rfc', 'max:191']]);
        $user = User::where('email', Str::lower(trim((string) $request->input('email'))))->first();
        $url = $user && ! $user->hasVerifiedEmail() ? $recovery->sendVerification($user) : null;

        return ApiResponse::ok([
            'dev_verification_url' => app()->environment('local') ? $url : null,
        ], 'If the account exists and is not yet verified, a new verification email has been sent.');
    }
}
