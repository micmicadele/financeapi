<?php

namespace App\Http\Requests\Finance\CRM;

use Illuminate\Foundation\Http\FormRequest;

class CancelContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_code' => ['required', 'string'],
            'contract_no' => ['required', 'string'],
            'date_from'   => ['required', 'date'],
            'date_to'     => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }
}
