<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_store_user()
    {
        // Créer un utilisateur authentifié
        $authUser = User::factory()->create();
        $token = $authUser->createToken('test-token')->plainTextToken;

        $institution = Institution::create(['nom' => 'Inst', 'sigle' => 'I']);
        $role = Role::create(['nom' => 'Admin', 'description' => 'Administrateur']);

        $payload = [
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'email' => 'jean@example.test',
            'password' => 'secret123',
            'institution_id' => $institution->id,
            'role_id' => $role->id,
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/users', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['email' => 'jean@example.test']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/users')
            ->assertStatus(200)
            ->assertJsonFragment(['email' => 'jean@example.test']);
    }
}
