<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ============================================================================
 *  API Resource = "cetakan" bentuk JSON yang dikirim ke frontend.
 * ============================================================================
 * Kenapa tidak return $user langsung?
 *   - Kita pilih sendiri field apa saja yang keluar (password dll aman).
 *   - Nama field bisa beda dengan kolom database tanpa mengubah tabel.
 *   - Kalau struktur tabel berubah, frontend tidak ikut rusak.
 *
 * Pakai:  return new UserResource($user);       -> { "data": {...} }
 *         return UserResource::collection($xs); -> { "data": [ ... ] }
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
        ];
    }
}
