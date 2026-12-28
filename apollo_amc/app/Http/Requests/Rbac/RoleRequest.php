<?php

namespace App\Http\Requests\Rbac;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission enforced by route middleware
    }

    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');
        $creating = $this->isMethod('post');
        $companyId = app(\App\Support\Tenancy\TenantContext::class)->companyId();

        return [
            'name' => [
                $creating ? 'required' : 'sometimes', 'string', 'min:2', 'max:80',
                Rule::unique('roles', 'name')->where('company_id', $companyId)->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'permissions.*' => ['string', 'distinct', 'max:100'],
        ];
    }
}
