<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Loi;
use App\Models\User;
use App\Models\Circuit;
use App\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_store_document()
    {
        // Créer un utilisateur authentifié
        $authUser = User::factory()->create();
        $token = $authUser->createToken('test-token')->plainTextToken;

        $institution = Institution::create(['nom' => 'Inst', 'sigle' => 'I']);
        $circuit = Circuit::create(['nom' => 'C1', 'type_texte' => 'loi', 'description' => null, 'actif' => true]);
        $loi = Loi::create([
            'numero_loi' => 'L-009',
            'titre' => 'T',
            'contenu' => 'C',
            'date_publication' => now()->toDateString(),
            'institution_id' => $institution->id,
            'circuit_id' => $circuit->id,
            'etat' => 'brouillon',
        ]);

        $user = User::create([
            'nom' => 'X',
            'prenom' => 'Y',
            'email' => 'u@example.test',
            'password' => 'secret123',
        ]);

        $payload = [
            'text_type' => 'loi',
            'text_id' => $loi->id,
            'name' => 'document.pdf',
            'file_path' => '/files/document.pdf',
            'file_type' => 'application/pdf',
            'is_signed' => false,
            'uploaded_by' => $user->id,
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/documents', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['name' => 'document.pdf']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/documents')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'document.pdf']);
    }
}
