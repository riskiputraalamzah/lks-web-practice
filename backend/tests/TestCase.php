<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Semua helper request (getJson, postJson, ...) berujung di method call() ini.
     *
     * Di dunia nyata setiap request HTTP dimulai dari nol. Di dalam test, semua
     * request memakai SATU aplikasi yang sama, sehingga guard Sanctum mengingat
     * user dari request sebelumnya. Akibatnya test bisa salah, misalnya token
     * yang sudah logout terlihat masih bisa dipakai, atau request kedua dianggap
     * dari user pertama walau token-nya berbeda.
     *
     * forgetGuards() menghapus ingatan itu, jadi token diperiksa ulang ke
     * database di setiap request, persis seperti kondisi nyata.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
