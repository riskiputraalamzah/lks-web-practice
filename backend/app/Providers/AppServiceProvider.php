<?php

namespace App\Providers;

use App\Services\JwtService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan service ke container Laravel.
     *
     * Dengan singleton ini, di mana pun kita minta JwtService
     * (lewat constructor controller/middleware), Laravel otomatis
     * membuatkan objeknya dengan nilai dari config/jwt.php.
     */
    public function register(): void
    {
        $this->app->singleton(JwtService::class, fn () => new JwtService(
            secret: (string) config('jwt.secret'),
            ttlMinutes: (int) config('jwt.ttl'),
            issuer: (string) config('jwt.issuer'),
        ));
    }

    public function boot(): void
    {
        // API Resource secara default membungkus hasil dalam "data".
        // Kita biarkan (TIDAK memanggil JsonResource::withoutWrapping())
        // supaya format konsisten: selalu { "data": ... }
        JsonResource::wrap('data');
    }
}
