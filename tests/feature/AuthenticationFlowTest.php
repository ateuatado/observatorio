<?php

declare(strict_types=1);

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class AuthenticationFlowTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testLoginPageAndUnauthenticatedPanelRedirect(): void
    {
        $login = $this->get('login');
        $login->assertStatus(200);
        self::assertStringContainsString('name="email"', $login->getBody());
        $this->get('painel')->assertRedirect();
    }

    public function testExternalReturnUrlIsRejected(): void
    {
        session()->setTempdata('beforeLoginUrl', 'https://example.invalid/redirect', 300);
        self::assertStringNotContainsString('example.invalid', config('Auth')->loginRedirect());
        session()->setTempdata('beforeLoginUrl', rtrim(config('App')->baseURL, '/') . '/painel/ocorrencias', 300);
        self::assertStringEndsWith('/painel/ocorrencias', config('Auth')->loginRedirect());
    }

    public function testValidCredentialsAuthenticateAndInvalidCredentialsDoNot(): void
    {
        $user = $this->createTestUser();
        $invalid = $this->post('login', ['email' => $user->email, 'password' => 'senha-incorreta', csrf_token() => csrf_hash()]);
        $invalid->assertRedirect();
        self::assertFalse(auth()->loggedIn());

        $valid = $this->post('login', ['email' => $user->email, 'password' => 'Test@123456!', csrf_token() => csrf_hash()]);
        $valid->assertRedirect();
        self::assertTrue(auth()->loggedIn());
        self::assertSame((int) $user->id, (int) auth()->id());
    }

    public function testLogoutEndsAuthenticatedSession(): void
    {
        $this->actingAsTestUser();
        $this->get('logout')->assertRedirect();
        self::assertFalse(auth()->loggedIn());
    }
}
