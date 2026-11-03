<?php

namespace App\Http\Requests\Finance\CRM;

use Illuminate\Foundation\Http\FormRequest;

class RecallContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_code' => ['required', 'string'],
            'contract_no' => ['required', 'string', 'regex:/^\d{3}-\d{7}$/'],
            'date_from'   => ['required', 'date'],
            'date_to'     => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }
}
