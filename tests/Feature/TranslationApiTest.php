<?php

namespace Tests\Feature;

use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    private function auth(): array
    {
        return ['Authorization' => 'Bearer ' . config('translation.api_tokens')[0]];
    }

    public function test_create_and_fetch(): void
    {
        $r = $this->withHeaders($this->auth())->postJson('/api/translations', [
            't_key' => 'home.title',
            'locale' => 'en',
            'content' => 'Home',
            'tags' => ['web']
        ])->assertCreated();

        $id = $r->json('id');

        $this->withHeaders($this->auth())
            ->getJson('/api/translations/'.$id)
            ->assertOk()
            ->assertJsonPath('t_key', 'home.title');
    }

    public function test_index_search(): void
    {
        Translation::create(['t_key'=>'a','locale'=>'en','content'=>'hello']);
        Translation::create(['t_key'=>'b','locale'=>'en','content'=>'world']);

        $this->withHeaders($this->auth())
            ->getJson('/api/translations?locale=en&q=hello')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_requires_auth(): void
    {
        $this->getJson('/api/translations')->assertStatus(401);
    }
}
