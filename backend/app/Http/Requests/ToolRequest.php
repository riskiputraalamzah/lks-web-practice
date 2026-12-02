<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi alat, dipakai untuk STORE dan UPDATE.
 * Pola sama dengan CategoryRequest (unique + ignore saat update).
 */
class ToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * prepareForValidation() dijalankan SEBELUM validasi.
     * Cocok untuk merapikan input, misal kode alat dijadikan huruf besar.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $tool = $this->route('tool');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => [
                'required', 'string', 'max:30', 'alpha_dash',
                Rule::unique('tools', 'code')->ignore($tool?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'stock' => ['required', 'integer', 'min:0', 'max:9999'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
