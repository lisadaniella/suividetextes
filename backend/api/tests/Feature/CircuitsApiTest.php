<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircuitsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_store_circuit()
    {
        // Créer un utilisateur authentifié
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $payload = [
            'nom' => 'Circuit Test',
            'type_texte' => 'loi',
            'description' => 'Description',
            'actif' => true,
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/circuits', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['nom' => 'Circuit Test']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/circuits')
            ->assertStatus(200)
            ->assertJsonFragment(['nom' => 'Circuit Test']);
    }
}
