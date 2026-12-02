<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi kategori, dipakai untuk STORE (POST) dan UPDATE (PUT) sekaligus.
 *
 * Trik penting saat UPDATE: aturan unique harus MENGABAIKAN data itu sendiri.
 * Kalau tidak, saat menyimpan ulang nama yang sama akan muncul error
 * "nama sudah dipakai" padahal itu namanya sendiri.
 *
 * $this->route('category') = model Category dari URL /categories/{category}
 *   - saat store  -> null  (URL tidak punya {category})
 *   - saat update -> objek Category yang sedang diedit
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // pembatasan role sudah dilakukan middleware 'role:admin'
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('categories', 'name')->ignore($category?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
