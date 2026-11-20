<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunityReportShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_user_can_view_single_report_details(): void
    {
        $user = User::create([
            'name' => 'Maria Silva',
            'email' => 'maria@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $report = CommunityReport::create([
            'user_id' => $user->id,
            'title' => 'Poste sem luz há semanas',
            'description' => 'Falta iluminação gerando insegurança aos pedestres.',
            'category' => 'ods_11',
            'status' => 'aberto',
            'votes_count' => 12,
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua dos Operários',
            'numero' => '88',
            'complemento' => 'Próximo à escola',
            'bairro' => 'São João',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->getJson("/api/reports/{$report->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $report->id)
            ->assertJsonPath('data.title', 'Poste sem luz há semanas')
            ->assertJsonPath('data.category', 'ods_11')
            ->assertJsonPath('data.votes_count', 12)
            ->assertJsonPath('data.user.name', 'Maria Silva')
            ->assertJsonPath('data.address.bairro', 'São João')
            ->assertJsonPath('data.address.complemento', 'Próximo à escola');
    }

    public function test_show_returns_404_for_non_existent_report(): void
    {
        $response = $this->getJson('/api/reports/999999');

        $response->assertStatus(404);
    }
}
