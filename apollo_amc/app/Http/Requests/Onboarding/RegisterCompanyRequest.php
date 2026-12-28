<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterCompanyRequest extends FormRequest
{
    public const RANGES = ['1-5', '6-20', '21-50', '51-200', '200+'];

    private const DISPOSABLE = ['mailinator.com', 'yopmail.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com',
        'temp-mail.org', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'dispostable.com', 'maildrop.cc'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'gstin' => $this->filled('gstin') ? Str::upper(trim((string) $this->input('gstin'))) : null,
            'mobile' => preg_replace('/\D/', '', (string) $this->input('mobile')),
        ]);
    }

    public function rules(): array
    {
        return [
            // Step 1 — account
            'owner_name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')],
            'password' => ['required', 'string', 'confirmed', 'max:200', Password::defaults()],
            // Step 2 — company
            'company_name' => ['required', 'string', 'min:2', 'max:150'],
            'industry_code' => ['required', 'string', Rule::exists('industry_templates', 'code')->where('is_active', true)],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'state_code' => ['required', 'regex:/^\d{2}$/'],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'country' => ['nullable', 'string', 'size:2'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', Rule::unique('companies', 'gstin')],
            'website' => ['nullable', 'url', 'max:255'],
            // Step 3 — business
            'employee_count_range' => ['nullable', Rule::in(self::RANGES)],
            'technician_count_range' => ['nullable', Rule::in(self::RANGES)],
            'approx_amc_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'service_categories' => ['nullable', 'array', 'max:20'],
            'service_categories.*' => ['string', 'max:60'],
            'notification_channels' => ['nullable', 'array'],
            'notification_channels.*' => [Rule::in(['email', 'whatsapp', 'sms'])],
            // Step 4 — terms
            'accept_terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists. Please sign in instead.',
            'mobile.unique' => 'This mobile number is already registered.',
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'gstin.unique' => 'A company with this GSTIN is already registered.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
            'accept_terms.accepted' => 'Please accept the terms of service and privacy policy.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $v) {
                $domain = Str::after((string) $this->input('email'), '@');
                if (in_array($domain, self::DISPOSABLE, true)) {
                    $v->errors()->add('email', 'Please use a permanent business or personal email address.');
                }
                $gstin = (string) $this->input('gstin');
                if ($gstin !== '' && substr($gstin, 0, 2) !== (string) $this->input('state_code')) {
                    $v->errors()->add('gstin', 'The GSTIN does not match the selected state.');
                }
            },
        ];
    }
}
