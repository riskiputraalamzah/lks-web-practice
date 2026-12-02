<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengajuan peminjaman oleh siswa.
 *
 * Perhatikan: user_id TIDAK diterima dari input!
 * user_id diambil dari token ($request->user()->id) di controller.
 * Kalau user_id diterima dari input, siswa bisa meminjam atas nama orang lain.
 */
class LoanStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tool_id' => ['required', 'integer', 'exists:tools,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'borrow_date' => ['required', 'date', 'after_or_equal:today'],
            'due_date' => ['required', 'date', 'after_or_equal:borrow_date'],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }
}
