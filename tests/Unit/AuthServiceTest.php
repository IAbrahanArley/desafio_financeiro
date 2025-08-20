<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Tenant;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $service;
    private User $user;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->tenant = Tenant::create([
            'id' => 'tenant-001',
            'name' => 'Empresa Teste',
            'domain' => 'teste.local',
            'database' => 'teste_db',
            'active' => true,
        ]);

        $this->user = User::create([
            'name' => 'Usuário Teste',
            'email' => 'teste@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'user',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);

        $this->service = new AuthService();
    }

    public function test_it_can_login_with_valid_credentials()
    {
        $result = $this->service->login('teste@empresa.com', '123456');

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        
        $this->assertEquals('Bearer', $result['token_type']);
        $this->assertEquals($this->user->id, $result['user']->id);
        $this->assertEquals($this->tenant->id, $result['user']->tenant->id);
    }

    public function test_it_cannot_login_with_invalid_email()
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Credenciais inválidas');

        $this->service->login('email_invalido@empresa.com', '123456');
    }

    public function test_it_cannot_login_with_invalid_password()
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Credenciais inválidas');

        $this->service->login('teste@empresa.com', 'senha_errada');
    }

    public function test_it_cannot_login_with_inactive_user()
    {
        $this->user->update(['active' => false]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Credenciais inválidas');

        $this->service->login('teste@empresa.com', '123456');
    }

    public function test_it_cannot_login_with_inactive_tenant()
    {
        $this->tenant->update(['active' => false]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Tenant inativo ou não encontrado');

        $this->service->login('teste@empresa.com', '123456');
    }

    public function test_it_cannot_login_with_user_without_tenant()
    {
        $this->tenant->update(['active' => false]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Tenant inativo ou não encontrado');

        $this->service->login('teste@empresa.com', '123456');
    }

    public function test_it_can_logout_user()
    {
        $token = $this->user->createToken('test-token')->plainTextToken;
        
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->user->id,
        ]);

        $result = $this->service->logout($this->user);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $this->user->id,
        ]);
    }

    public function test_it_can_get_user_data()
    {
        $userData = $this->service->me($this->user);

        $this->assertInstanceOf(User::class, $userData);
        $this->assertEquals($this->user->id, $userData->id);
        $this->assertEquals($this->tenant->id, $userData->tenant->id);
        $this->assertEquals($this->tenant->name, $userData->tenant->name);
    }

    public function test_it_can_refresh_user_token()
    {
        $oldToken = $this->user->createToken('old-token')->plainTextToken;
        
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->user->id,
        ]);

        $result = $this->service->refreshToken($this->user);

        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        $this->assertEquals('Bearer', $result['token_type']);
        
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $this->user->id,
            'name' => 'old-token',
        ]);
    }

    public function test_it_creates_unique_tokens_for_different_users()
    {
        $user2 = User::create([
            'name' => 'Usuário 2',
            'email' => 'user2@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'user',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);

        $result1 = $this->service->login('teste@empresa.com', '123456');
        $result2 = $this->service->login('user2@empresa.com', '123456');

        $this->assertNotEquals($result1['token'], $result2['token']);
    }

    public function test_it_loads_tenant_relationship_on_login()
    {
        $result = $this->service->login('teste@empresa.com', '123456');

        $this->assertTrue($result['user']->relationLoaded('tenant'));
        $this->assertEquals($this->tenant->name, $result['user']->tenant->name);
    }

    public function test_it_loads_tenant_relationship_on_me()
    {
        $userData = $this->service->me($this->user);

        $this->assertTrue($userData->relationLoaded('tenant'));
        $this->assertEquals($this->tenant->name, $userData->tenant->name);
    }
}
