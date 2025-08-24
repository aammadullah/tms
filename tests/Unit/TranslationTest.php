<?php

namespace Tests\Unit;

use App\Models\Translation;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_persists(): void
    {
        Translation::create(['t_key' => 'cart.title', 'locale' => 'en', 'content' => 'Cart']);
        $this->assertDatabaseHas('translations', ['t_key' => 'cart.title', 'locale' => 'en']);
    }
}
