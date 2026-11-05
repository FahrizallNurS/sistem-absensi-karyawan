<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_the_admin_dashboard(): void
    {
        $this->get('/')->assertRedirect('/admin/dashboard');
    }
}
