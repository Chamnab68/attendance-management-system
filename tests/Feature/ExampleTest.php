<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_language_choice_is_saved_and_used_on_the_login_page(): void
    {
        $this->get('/login')
            ->assertSee('<html lang="km">', false)
            ->assertSee('ចូលប្រើប្រាស់')
            ->assertSee('images/flags/kh.png');

        $this->from('/login')
            ->post('/language', ['locale' => 'en', 'return_to' => '/login'])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('<html lang="en">', false)
            ->assertSee('Sign in to your account')
            ->assertSee('images/flags/en.png');

        $this->from('/login')
            ->post('/language', ['locale' => 'km', 'return_to' => '/login'])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('<html lang="km">', false)
            ->assertSee('ចូលប្រើប្រាស់');
    }

    public function test_only_supported_languages_can_be_selected(): void
    {
        $this->post('/language', ['locale' => 'fr'])->assertStatus(422);
    }
}
