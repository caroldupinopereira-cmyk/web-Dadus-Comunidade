<?php

namespace App\Modules\Citizens\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCitizenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('create_citizen_draft');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'legal_name' => ['required', 'string', 'min:2', 'max:180'],
            'dob_unknown' => ['nullable', 'boolean'],
            'dob' => ['required_unless:dob_unknown,1', 'nullable', 'date', 'before_or_equal:today'],
            'dob_unknown_reason' => ['required_if:dob_unknown,1', 'nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:M,F,other,unknown'],
            'bi_number' => ['nullable', 'string', 'max:40'],
            'electoral_number' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address_landmark' => ['nullable', 'string', 'max:255'],
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'posto_id' => ['nullable', 'integer', 'exists:postos,id'],
            'suco_id' => ['required', 'integer', 'exists:sucos,id'],
            'aldeia_id' => ['required', 'integer', 'exists:aldeias,id'],
            'household_id' => ['nullable', 'integer', 'exists:households,id'],
            'create_household' => ['nullable', 'boolean'],
            'role_in_household' => ['nullable', 'string', 'in:head,spouse,child,other'],
        ];
    }
}
