<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObserverReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_observer_cannot_create_text(): void
    {
        $institution = Institution::create(['nom' => 'Ministère test', 'sigle' => 'MT']);
        $role = Role::create(['nom' => 'Observateur', 'description' => 'Lecture seule']);

        $user = User::create([
            'nom' => 'Dupont',
            'prenom' => 'Alice',
            'email' => 'observer@example.test',
            'password' => 'secret123',
            'institution_id' => $institution->id,
            'role_id' => $role->id,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/lois', [
                'titre' => 'Projet de loi test',
                'contenu' => 'Contenu de test',
                'institution_id' => $institution->id,
            ])
            ->assertStatus(403)
            ->assertJsonPath('error', 'Rôle Observateur en lecture seule : création de texte interdite.');
    }
}
