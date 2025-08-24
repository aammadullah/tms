<?php

namespace Tests\Feature;

use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    use RefreshDatabase;

    private function auth(): array
    {
        return ['Authorization' => 'Bearer ' . config('translation.api_tokens')[0]];
    }

    public function test_export_map(): void
    {
        Translation::create(['t_key'=>'cart.title','locale'=>'en','content'=>'Cart']);
        $res = $this->withHeaders($this->auth())->get('/api/export?locale=en');
        $res->assertOk();
        $this->assertStringContainsString('cart.title', $res->streamedContent());
    }
}
