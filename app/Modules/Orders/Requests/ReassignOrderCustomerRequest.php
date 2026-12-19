<?php

namespace App\Modules\Orders\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReassignOrderCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_uuid' => ['nullable', 'string', 'uuid'],
            'expected_customer_uuid' => ['present', 'nullable', 'string', 'uuid'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'allow_unlink' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'expected_customer_uuid.present' => 'El campo expected_customer_uuid es obligatorio en la solicitud de reasignación.',
            'reason.required' => 'El motivo de reasignación es obligatorio.',
            'reason.min' => 'El motivo de reasignación debe tener al menos 5 caracteres.',
        ];
    }
}
