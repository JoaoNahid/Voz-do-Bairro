<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunityReportCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_create_community_report(): void
    {
        $response = $this->postJson('/api/reports', [
            'title' => 'Buraco na rua',
            'description' => 'Buraco grande perto da esquina.',
            'category' => 'ods_09',
            'address' => [
                'cep' => '37550000',
                'logradouro' => 'Rua Central',
                'numero' => '100',
                'bairro' => 'Centro',
                'cidade' => 'Pouso Alegre',
                'uf' => 'MG',
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_authenticated_citizen_can_create_community_report_with_polymorphic_address(): void
    {
        $user = User::create([
            'name' => 'Morador Teste',
            'email' => 'morador@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/reports', [
            'title' => 'Vazamento de água limpa na calçada',
            'description' => 'Tubulação rompida jorrando água potável dia e noite.',
            'category' => 'ods_06',
            'address' => [
                'cep' => '37550000',
                'logradouro' => 'Avenida Vicente Simões',
                'numero' => '450',
                'complemento' => 'Em frente à farmácia',
                'bairro' => 'Recanto dos Fernandes',
                'cidade' => 'Pouso Alegre',
                'uf' => 'MG',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Vazamento de água limpa na calçada')
            ->assertJsonPath('data.category', 'ods_06')
            ->assertJsonPath('data.status', 'aberto')
            ->assertJsonPath('data.votes_count', 0)
            ->assertJsonPath('data.address.bairro', 'Recanto dos Fernandes')
            ->assertJsonPath('data.address.cep', '37550000');

        $this->assertDatabaseHas('community_reports', [
            'user_id' => $user->id,
            'title' => 'Vazamento de água limpa na calçada',
            'category' => 'ods_06',
            'status' => 'aberto',
            'votes_count' => 0,
        ]);

        $this->assertDatabaseHas('addresses', [
            'addressable_type' => CommunityReport::class,
            'bairro' => 'Recanto dos Fernandes',
            'numero' => '450',
        ]);
    }

    public function test_creation_fails_when_required_fields_are_missing(): void
    {
        $user = User::create([
            'name' => 'Morador Teste',
            'email' => 'morador2@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/reports', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description', 'category', 'address']);
    }

    public function test_creation_validates_min_max_lengths_and_invalid_category(): void
    {
        $user = User::create([
            'name' => 'Morador Teste',
            'email' => 'morador3@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/reports', [
            'title' => 'Ops', // < 5 chars
            'description' => 'Curto', // < 10 chars
            'category' => 'invalida_categoria',
            'address' => [
                'cep' => '123', // invalid CEP
                'logradouro' => '',
                'numero' => '',
                'bairro' => '',
                'cidade' => '',
                'uf' => 'M', // != 2 chars
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'title',
                'description',
                'category',
                'address.cep',
                'address.logradouro',
                'address.numero',
                'address.bairro',
                'address.cidade',
                'address.uf',
            ]);
    }
}
