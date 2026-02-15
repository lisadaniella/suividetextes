<?php

namespace Tests\Feature;

use App\Models\Circuit;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoisApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_store_loi()
    {
        // Créer un utilisateur authentifié
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $institution = Institution::create(['nom' => 'Inst', 'sigle' => 'INST']);
        $circuit = Circuit::create(['nom' => 'C1', 'type_texte' => 'loi', 'description' => null, 'actif' => true]);

        $payload = [
            'numero_loi' => 'L-001',
            'titre' => 'Titre test',
            'contenu' => 'Contenu',
            'date_publication' => now()->toDateString(),
            'institution_id' => $institution->id,
            'circuit_id' => $circuit->id,
            'etat' => 'brouillon',
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/lois', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['numero_loi' => 'L-001']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/lois')
            ->assertStatus(200)
            ->assertJsonFragment(['numero_loi' => 'L-001']);
    }
}
