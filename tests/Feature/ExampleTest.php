<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** Halaman utama mengarahkan tamu ke login (middleware auth) */
    public function test_halaman_utama_mengarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
