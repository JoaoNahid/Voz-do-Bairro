<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunityReportPublicListingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Cidadão Ativo',
            'email' => 'cidadao@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);
    }

    public function test_public_user_can_list_community_reports_without_authentication(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Vazamento de esgoto na calçada',
            'description' => 'Esgoto a céu aberto causando mau cheiro.',
            'category' => 'ods_03',
            'status' => 'aberto',
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua do Comércio',
            'numero' => '12',
            'bairro' => 'Centro',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->getJson('/api/reports');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'category',
                        'status',
                        'votes_count',
                        'address',
                        'user',
                    ],
                ],
                'current_page',
                'total',
            ])
            ->assertJsonFragment(['title' => 'Vazamento de esgoto na calçada']);
    }

    public function test_public_user_can_filter_reports_by_neighborhood(): void
    {
        $reportA = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Buraco no Recanto',
            'description' => 'Buraco fundo na entrada.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);
        $reportA->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua 1',
            'numero' => '10',
            'bairro' => 'Recanto dos Fernandes',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $reportB = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Poste queimado no Centro',
            'description' => 'Rua escura à noite.',
            'category' => 'ods_11',
            'status' => 'aberto',
        ]);
        $reportB->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Avenida Principal',
            'numero' => '200',
            'bairro' => 'Centro',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->getJson('/api/reports?neighborhood=Recanto%20dos%20Fernandes');

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Buraco no Recanto'])
            ->assertJsonMissing(['title' => 'Poste queimado no Centro']);
    }

    public function test_public_user_can_filter_reports_by_category(): void
    {
        $reportOds6 = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Falta de água',
            'description' => 'Sem abastecimento há 2 dias.',
            'category' => 'ods_06',
            'status' => 'aberto',
        ]);
        $reportOds6->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua 2',
            'numero' => '20',
            'bairro' => 'São Geraldo',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $reportOds9 = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Ponte com rachadura',
            'description' => 'Risco de colapso.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);
        $reportOds9->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua 3',
            'numero' => '30',
            'bairro' => 'São Geraldo',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->getJson('/api/reports?category=ods_06');

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Falta de água'])
            ->assertJsonMissing(['title' => 'Ponte com rachadura']);
    }

    public function test_public_neighborhoods_endpoint_returns_distinct_bairros(): void
    {
        $rep1 = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Relato 1',
            'description' => 'Descrição 1',
            'category' => 'other',
            'status' => 'aberto',
        ]);
        $rep1->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua A',
            'numero' => '1',
            'bairro' => 'Recanto dos Fernandes',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $rep2 = CommunityReport::create([
            'user_id' => $this->user->id,
            'title' => 'Relato 2',
            'description' => 'Descrição 2',
            'category' => 'other',
            'status' => 'aberto',
        ]);
        $rep2->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua B',
            'numero' => '2',
            'bairro' => 'Recanto dos Fernandes',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->getJson('/api/reports/neighborhoods');

        $response->assertStatus(200)
            ->assertJson(['data' => ['Recanto dos Fernandes']]);
    }
}
