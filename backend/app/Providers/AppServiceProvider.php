<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan service ke container Laravel.
     *
     * Kosong, karena Sanctum sudah mendaftarkan dirinya sendiri lewat
     * SanctumServiceProvider (package auto-discovery).
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // API Resource secara default membungkus hasil dalam "data".
        // Kita biarkan (TIDAK memanggil JsonResource::withoutWrapping())
        // supaya format konsisten: selalu { "data": ... }
        JsonResource::wrap('data');
    }
}
