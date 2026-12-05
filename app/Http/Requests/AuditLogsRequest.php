<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['required', 'string', 'max:50'],
            'auditable_type' => ['nullable', 'string', 'max:100', 'required_with:auditable_id'],
            'auditable_id' => ['nullable', 'integer', 'required_with:auditable_type'],
            'old_values' => ['nullable', 'array'],
            'new_values' => ['nullable', 'array'],
            'ip_address' => ['nullable', 'ip'],
            'user_agent' => ['nullable', 'string'],
        ];
    }
}
