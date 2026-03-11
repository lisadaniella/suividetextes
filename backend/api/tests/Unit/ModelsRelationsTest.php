<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Circuit;
use App\Models\EtapeCircuit;
use App\Models\HistoriqueEtapeTexte;
use App\Models\Intervention;
use App\Models\Institution;
use App\Models\User;
use App\Models\Loi;

class ModelsRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_circuit_and_etape_relations()
    {
        $circuit = Circuit::create([
            'nom' => 'Test Circuit',
            'type_texte' => 'loi',
            'description' => 'desc',
            'actif' => true,
        ]);

        $institution = Institution::create([
            'nom' => 'Ministère Test',
            'sigle' => 'MT',
            'matricule' => 'MT-001',
        ]);

        $etape = EtapeCircuit::create([
            'circuit_id' => $circuit->id,
            'ordre' => 1,
            'institution_id' => $institution->id,
            'obligatoire' => true,
            'peut_retourner' => false,
        ]);

        $this->assertEquals(1, $circuit->etapes()->count());
        $this->assertEquals($circuit->id, $etape->circuit->id);
        $this->assertEquals($institution->id, $etape->institution_id);
    }

    public function test_historique_and_intervention_morph_relations()
    {
        $institution = Institution::create([
            'nom' => 'Ministère Test',
            'sigle' => 'MT',
            'matricule' => 'MT-002',
        ]);

        $user = User::factory()->create();

        $circuit = Circuit::create([
            'nom' => 'Circuit 2',
            'type_texte' => 'loi',
            'description' => 'desc',
            'actif' => true,
        ]);

        $etape = EtapeCircuit::create([
            'circuit_id' => $circuit->id,
            'ordre' => 1,
            'institution_id' => $institution->id,
            'obligatoire' => true,
            'peut_retourner' => false,
        ]);

        $loi = Loi::create([
            'numero_loi' => 'L-1',
            'titre' => 'Titre',
            'contenu' => 'Contenu',
            'date_publication' => now(),
            'institution_id' => $institution->id,
            'circuit_id' => $circuit->id,
            'etat' => 'draft',
        ]);

        // create historique using migration column names (texte_type/texte_id)
        $historique = HistoriqueEtapeTexte::create([
            'texte_type' => Loi::class,
            'texte_id' => $loi->id,
            'etape_circuit_id' => $etape->id,
            'statut' => 'en_cours',
            'commentaire' => 'Premier historique',
            'user_id' => $user->id,
        ]);

        // Verify historique relation to text (morph)
        $this->assertNotNull($historique->text);
        
        $text = $historique->text;
        $this->assertInstanceOf(Loi::class, $text);
        $this->assertEquals($loi->id, $text->id);

        $intervention = Intervention::create([
            'text_type' => Loi::class,
            'text_id' => $loi->id,
            'institutions_id' => $institution->id,
            'etapes_circuits_id' => $etape->id,
            'intervention_type' => 'validation',
            'status' => 'en_attente',
            'comment' => 'Intervention test',
            'user_id' => $user->id,
        ]);

        $this->assertEquals($loi->id, $intervention->text_id);
        $this->assertEquals($institution->id, $intervention->institutions_id);
        $this->assertEquals($etape->id, $intervention->etapes_circuits_id);
    }
}
