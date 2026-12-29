<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_and_officer_login_page_are_accessible(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Hahu Rejistu')
            ->assertSee("Tama nu'udar Ofisiál");
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();
    }
}
