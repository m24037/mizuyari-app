<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportPlantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'CSVファイルを選択してください。',
            'file.mimes' => 'CSV形式のファイルを選択してください。',
            'file.max' => 'ファイルは2MBまでです。',
        ];
    }
}
