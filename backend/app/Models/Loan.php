<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'tool_id', 'quantity', 'borrow_date', 'due_date', 'purpose',
    'status', 'admin_note', 'decided_at', 'returned_at',
])]
class Loan extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'borrow_date' => 'date',
            'due_date' => 'date',
            'decided_at' => 'datetime',
            'returned_at' => 'datetime',
            'status' => LoanStatus::class, // string 'pending' <-> LoanStatus::Pending
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }
}
