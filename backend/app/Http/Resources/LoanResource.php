<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            // Tanggal dikirim dalam format standar (Y-m-d / ISO 8601).
            // Format tampilan ("2 Desember 2026") adalah tugas FRONTEND.
            'borrow_date' => $this->borrow_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'purpose' => $this->purpose,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            // Daftar aksi yang SAH berikutnya. Frontend memakai ini untuk
            // menentukan tombol mana yang ditampilkan (Setujui/Tolak/Kembalikan),
            // jadi aturan flow tidak perlu ditulis ulang di React.
            'allowed_next' => array_map(fn ($s) => $s->value, $this->status->allowedNext()),
            'admin_note' => $this->admin_note,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => new UserResource($this->whenLoaded('user')),
            'tool' => new ToolResource($this->whenLoaded('tool')),
        ];
    }
}
