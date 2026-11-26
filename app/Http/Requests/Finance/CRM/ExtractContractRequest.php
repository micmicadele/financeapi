<?php

namespace App\Http\Requests\Finance\CRM;

use Illuminate\Foundation\Http\FormRequest;

class ExtractContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'brcode'    => ['required', 'string'],
            'date_from' => ['required', 'date'],
            'date_to'   => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }
}
