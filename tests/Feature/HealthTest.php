<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_check_returns_successful_response(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'app',
                     'status',
                     'database',
                     'cache',
                     'php',
                     'laravel',
                     'timestamp',
                 ]);
    }
}
