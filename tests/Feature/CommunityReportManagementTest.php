<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunityReportManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::create([
            'name' => 'Autor do Relato',
            'email' => 'autor@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->otherUser = User::create([
            'name' => 'Outro Munícipe',
            'email' => 'outro@exemplo.com',
            'password' => Hash::make('Password123!'),
        ]);
    }

    public function test_author_can_view_own_reports_list(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Minha demanda no bairro',
            'description' => 'Problema relatado por mim.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua do Autor',
            'numero' => '10',
            'bairro' => 'Recanto dos Fernandes',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->actingAs($this->author)->getJson('/api/reports/my-reports');

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Minha demanda no bairro']);
    }

    public function test_author_can_update_own_open_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Título Antigo do Relato',
            'description' => 'Descrição antiga do problema relatado.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua 1',
            'numero' => '10',
            'bairro' => 'Recanto dos Fernandes',
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        $response = $this->actingAs($this->author)->putJson("/api/reports/{$report->id}", [
            'title' => 'Título Atualizado e Corrigido',
            'description' => 'Descrição atualizada com detalhes adicionais do transtorno.',
            'category' => 'ods_11',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Título Atualizado e Corrigido')
            ->assertJsonPath('data.category', 'ods_11');

        $this->assertDatabaseHas('community_reports', [
            'id' => $report->id,
            'title' => 'Título Atualizado e Corrigido',
            'category' => 'ods_11',
        ]);
    }

    public function test_non_author_cannot_update_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Relato do Autor Original',
            'description' => 'Descrição do autor original.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $response = $this->actingAs($this->otherUser)->putJson("/api/reports/{$report->id}", [
            'title' => 'Tentativa Indevida de Alteração',
            'description' => 'Descrição modificada por terceiro não autorizado.',
            'category' => 'ods_09',
        ]);

        $response->assertStatus(403);
    }

    public function test_author_can_resolve_open_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Buraco que já foi tapado',
            'description' => 'A prefeitura esteve no local e tapou o buraco.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $response = $this->actingAs($this->author)->patchJson("/api/reports/{$report->id}/resolve");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'resolvido');

        $this->assertDatabaseHas('community_reports', [
            'id' => $report->id,
            'status' => 'resolvido',
        ]);
    }

    public function test_author_cannot_update_already_resolved_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Relato Já Resolvido',
            'description' => 'Descrição de demanda concluída.',
            'category' => 'ods_09',
            'status' => 'resolvido',
        ]);

        $response = $this->actingAs($this->author)->putJson("/api/reports/{$report->id}", [
            'title' => 'Tentando Modificar Resolvido',
            'description' => 'Não deveria ser permitido alterar.',
            'category' => 'ods_09',
        ]);

        $response->assertStatus(403);
    }

    public function test_author_can_cancel_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Demanda cancelada pelo morador',
            'description' => 'Informei errado e desejo cancelar.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $response = $this->actingAs($this->author)->deleteJson("/api/reports/{$report->id}");

        $response->assertStatus(200);

        $this->assertDatabaseHas('community_reports', [
            'id' => $report->id,
            'status' => 'cancelado',
        ]);
    }

    public function test_non_author_cannot_cancel_report(): void
    {
        $report = CommunityReport::create([
            'user_id' => $this->author->id,
            'title' => 'Demanda do autor',
            'description' => 'Tentativa de exclusão por terceiro.',
            'category' => 'ods_09',
            'status' => 'aberto',
        ]);

        $response = $this->actingAs($this->otherUser)->deleteJson("/api/reports/{$report->id}");

        $response->assertStatus(403);
    }
}
