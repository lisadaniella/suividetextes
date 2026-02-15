<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupraAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_supra_cannot_manage_supra_actions()
    {
        $institution = Institution::create(['nom' => 'Min Test', 'sigle' => 'MT', 'matricule' => 'MT-1']);

        $normal = User::create([
            'nom' => 'Normal', 'prenom' => 'User', 'email' => 'normal@example.com', 'password' => 'password', 'institution_id' => $institution->id,
        ]);

        $target = User::create([
            'nom' => 'Target', 'prenom' => 'User', 'email' => 'target@example.com', 'password' => 'password', 'institution_id' => $institution->id,
        ]);

        $this->actingAs($normal)->postJson('/api/institutions/'.$institution->id.'/promote-supra-admin', [
            'user_id' => $target->id,
        ])->assertStatus(403);
    }

    public function test_supra_can_promote_and_demote()
    {
        $institution = Institution::create(['nom' => 'Min Test', 'sigle' => 'MT', 'matricule' => 'MT-2']);

        $supra = User::create([
            'nom' => 'Supra', 'prenom' => 'Admin', 'email' => 'supra@example.com', 'password' => 'password', 'institution_id' => $institution->id, 'is_supra_admin' => true,
        ]);

        $target = User::create([
            'nom' => 'Target', 'prenom' => 'User', 'email' => 'target2@example.com', 'password' => 'password', 'institution_id' => $institution->id,
        ]);

        $this->actingAs($supra)->postJson('/api/institutions/'.$institution->id.'/promote-supra-admin', [
            'user_id' => $target->id,
        ])->assertStatus(200)->assertJsonPath('data.is_supra_admin', true);

        $this->actingAs($supra)->postJson('/api/institutions/'.$institution->id.'/demote-supra-admin', [
            'user_id' => $target->id,
        ])->assertStatus(200)->assertJsonPath('data.is_supra_admin', false);
    }

    public function test_supra_can_assign_and_revoke_role()
    {
        $institution = Institution::create(['nom' => 'Min Test', 'sigle' => 'MT', 'matricule' => 'MT-3']);

        $supra = User::create([
            'nom' => 'Supra', 'prenom' => 'Admin', 'email' => 'supra2@example.com', 'password' => 'password', 'institution_id' => $institution->id, 'is_supra_admin' => true,
        ]);

        $role = Role::create(['nom' => 'Agent', 'description' => 'Agent']);

        $user = User::create([
            'nom' => 'User', 'prenom' => 'One', 'email' => 'u1@example.com', 'password' => 'password', 'institution_id' => $institution->id,
        ]);

        $this->actingAs($supra)->postJson('/api/institutions/'.$institution->id.'/assign-role', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ])->assertStatus(200)->assertJsonPath('data.role_id', $role->id);

        $this->actingAs($supra)->postJson('/api/institutions/'.$institution->id.'/revoke-role', [
            'user_id' => $user->id,
        ])->assertStatus(200)->assertJsonPath('data.role_id', null);
    }
}
