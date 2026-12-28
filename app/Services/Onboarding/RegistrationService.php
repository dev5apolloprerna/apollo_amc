<?php

namespace App\Services\Onboarding;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\AccountRecoveryService;
use App\Services\Billing\SubscriptionService;
use App\Services\Tenancy\CompanyProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Self-service company registration:
 *   register()  → user (unverified) + company (pending_verification) + roles + template
 *   activateAfterVerification() → company active + 7-day trial (on email verification)
 */
class RegistrationService
{
    public function __construct(
        private readonly CompanyProvisioner $provisioner,
        private readonly IndustryTemplateApplier $templates,
        private readonly AccountRecoveryService $recovery,
        private readonly SubscriptionService $subscriptions,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{user:User,company:Company,verification_url:?string} */
    public function register(array $d): array
    {
        [$user, $membership] = DB::transaction(function () use ($d) {
            $user = User::forceCreate([
                'name' => $d['owner_name'],
                'email' => Str::lower(trim($d['email'])),
                'mobile' => $d['mobile'],
                'password' => $d['password'],
            ]);

            $membership = $this->provisioner->provision([
                'name' => $d['company_name'],
                'industry_code' => $d['industry_code'],
                'gstin' => isset($d['gstin']) ? Str::upper($d['gstin']) : null,
                'email' => $user->email,
                'phone' => $d['mobile'],
                'website' => $d['website'] ?? null,
                'address' => [
                    'line1' => $d['address_line1'], 'line2' => $d['address_line2'] ?? null, 'city' => $d['city'],
                    'state' => $d['state'], 'pincode' => $d['pincode'], 'country' => $d['country'] ?? 'IN',
                ],
                'state_code' => $d['state_code'],
                'employee_count_range' => $d['employee_count_range'] ?? null,
                'technician_count_range' => $d['technician_count_range'] ?? null,
                'approx_amc_count' => $d['approx_amc_count'] ?? null,
                'service_categories' => $d['service_categories'] ?? [],
                'notification_channels' => $d['notification_channels'] ?? ['email'],
                'onboarding' => ['completed' => [], 'skipped' => []],
            ], $user, 'pending_verification');

            $membership->company->forceFill(['terms_accepted_at' => now()])->save();
            $this->templates->apply($membership->company, $d['industry_code']);

            return [$user, $membership];
        });

        $url = $this->recovery->sendVerification($user);
        $this->audit->record('company.registered', $membership->company, [
            'company_id' => $membership->company_id, 'actor_type' => 'user', 'actor_id' => $user->id,
            'new' => ['company' => $membership->company->name, 'industry' => $d['industry_code']],
        ]);

        return ['user' => $user, 'company' => $membership->company, 'verification_url' => $url];
    }

    /** Called after a user verifies their email: activates companies they own and starts trials. */
    public function activateAfterVerification(User $user): void
    {
        $owned = CompanyMembership::with('company')->where('user_id', $user->id)->where('is_owner', true)->get();
        foreach ($owned as $m) {
            $company = $m->company;
            if (! $company || $company->status !== 'pending_verification') {
                continue;
            }
            DB::transaction(function () use ($company, $user) {
                $company->forceFill(['status' => 'active'])->save();
                $this->subscriptions->startTrial($company);
                $this->audit->record('subscription.trial_started', $company, [
                    'company_id' => $company->id, 'actor_type' => 'user', 'actor_id' => $user->id,
                ]);
            });
        }
    }
}
