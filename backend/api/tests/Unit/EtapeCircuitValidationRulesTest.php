<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\EtapeCircuitController;
use App\Http\Requests\EtapeCircuitRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class EtapeCircuitValidationRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('etapes_circuits');
        Schema::dropIfExists('circuits');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('users');

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('sigle');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('prenom')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedBigInteger('institution_id')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_supra_admin')->default(false);
            $table->timestamps();
        });

        Schema::create('circuits', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('type_texte');
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('etapes_circuits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('circuit_id');
            $table->integer('ordre');
            $table->unsignedBigInteger('institution_id');
            $table->string('nom')->nullable();
            $table->boolean('obligatoire')->default(true);
            $table->boolean('peut_retourner')->default(false);
            $table->timestamps();
            $table->unique(['circuit_id', 'ordre']);
        });
    }

    public function test_order_rules_are_split_into_individual_validation_items(): void
    {
        $request = new EtapeCircuitRequest();
        $rules = $request->rules();

        $this->assertSame(['required', 'integer', 'min:1'], array_slice($rules['ordre'], 0, 3));
        $this->assertSame(['required', 'integer', 'exists:circuits,id'], array_slice($rules['circuit_id'], 0, 3));
    }

    public function test_order_unique_rule_ignores_current_step_during_update(): void
    {
        $institutionId = DB::table('institutions')->insertGetId([
            'nom' => 'Ministère Test',
            'sigle' => 'MT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $circuitId = DB::table('circuits')->insertGetId([
            'nom' => 'Circuit validation',
            'type_texte' => 'loi',
            'description' => 'desc',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $stepId = DB::table('etapes_circuits')->insertGetId([
            'circuit_id' => $circuitId,
            'ordre' => 1,
            'nom' => 'Étape 1',
            'institution_id' => $institutionId,
            'obligatoire' => true,
            'peut_retourner' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = EtapeCircuitRequest::create('/etapes-circuits/' . $stepId, 'PUT', [
            'circuit_id' => $circuitId,
            'ordre' => 1,
            'nom' => 'Étape 1 mise à jour',
            'institution_id' => $institutionId,
        ]);

        $route = new Route('PUT', '/etapes-circuits/{etapes_circuit}', []);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_reordering_an_step_shifts_the_intermediate_steps_in_the_same_circuit(): void
    {
        $institutionId = DB::table('institutions')->insertGetId([
            'nom' => 'Ministère Test',
            'sigle' => 'MT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('users')->insertGetId([
            'nom' => 'Super',
            'prenom' => 'Admin',
            'email' => 'superadmin@test.com',
            'password' => bcrypt('password'),
            'institution_id' => $institutionId,
            'role_id' => null,
            'is_supra_admin' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = \App\Models\User::find($userId);
        $this->actingAs($user);

        $circuitId = DB::table('circuits')->insertGetId([
            'nom' => 'Circuit validation',
            'type_texte' => 'loi',
            'description' => 'desc',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $stepIds = [];
        foreach ([1, 2, 3, 4, 5] as $ordre) {
            $stepIds[$ordre] = DB::table('etapes_circuits')->insertGetId([
                'circuit_id' => $circuitId,
                'ordre' => $ordre,
                'nom' => 'Étape ' . $ordre,
                'institution_id' => $institutionId,
                'obligatoire' => true,
                'peut_retourner' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $request = EtapeCircuitRequest::create('/etapes-circuits/' . $stepIds[5], 'PUT', [
            'circuit_id' => $circuitId,
            'ordre' => 2,
            'nom' => 'Étape 5',
            'institution_id' => $institutionId,
        ]);

        $route = new Route('PUT', '/etapes-circuits/{etapes_circuit}', []);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $response = app(EtapeCircuitController::class)->update($request, $stepIds[5]);
        $payload = $response->getData(true);
        $steps = collect($payload['data'])->sortBy('ordre')->values();

        $this->assertSame($stepIds[5], $steps->firstWhere('ordre', 2)['id']);
        $this->assertSame($stepIds[2], $steps->firstWhere('ordre', 3)['id']);
        $this->assertSame($stepIds[3], $steps->firstWhere('ordre', 4)['id']);
        $this->assertSame($stepIds[4], $steps->firstWhere('ordre', 5)['id']);
        $this->assertSame([1, 2, 3, 4, 5], $steps->pluck('ordre')->all());
    }
}
