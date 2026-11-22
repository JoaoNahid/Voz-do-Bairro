<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\CommunityReportVote;
use App\Models\CommunityReportVoteHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunityReportVotingTest extends TestCase
{
    use RefreshDatabase;

    private function createCitizen(string $name, string $email, string $bairro = 'Recanto dos Fernandes'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
        ]);

        $user->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua Principal',
            'numero' => '10',
            'bairro' => $bairro,
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        return $user;
    }

    private function createReport(User $author, string $bairro = 'Recanto dos Fernandes', string $status = 'aberto'): CommunityReport
    {
        $report = CommunityReport::create([
            'user_id' => $author->id,
            'title' => 'Problema de iluminação na praça',
            'description' => 'Lâmpadas queimadas há mais de duas semanas.',
            'category' => 'ods_09',
            'status' => $status,
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Praça Central',
            'numero' => 'SN',
            'bairro' => $bairro,
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        return $report;
    }

    public function test_unauthenticated_user_cannot_vote(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $report = $this->createReport($author);

        $response = $this->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $response->assertStatus(401);
    }

    public function test_author_cannot_vote_on_their_own_report(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $report = $this->createReport($author);

        $response = $this->actingAs($author)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $response->assertStatus(403);
        $this->assertEquals(0, CommunityReportVote::count());
    }

    public function test_cannot_vote_on_closed_report(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author, 'Recanto dos Fernandes', 'resolvido');

        $response = $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $response->assertStatus(403);
    }

    public function test_authenticated_citizen_can_cast_favorable_vote(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author);

        $response = $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Apoio registrado com sucesso!',
                'action' => 'created',
                'report' => [
                    'id' => $report->id,
                    'upvotes_count' => 1,
                    'downvotes_count' => 0,
                    'score' => 1,
                    'user_vote' => 'favorable',
                ],
            ]);

        $this->assertDatabaseHas('community_report_votes', [
            'community_report_id' => $report->id,
            'user_id' => $voter->id,
            'vote_type' => 'favorable',
            'is_local_resident' => true,
        ]);

        $this->assertDatabaseHas('community_report_vote_histories', [
            'community_report_id' => $report->id,
            'user_id' => $voter->id,
            'action' => 'favorable',
            'previous_action' => null,
            'is_local_resident' => true,
        ]);
    }

    public function test_authenticated_citizen_can_cast_unfavorable_vote(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author);

        $response = $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'unfavorable',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Contestação registrada com sucesso!',
                'action' => 'created',
                'report' => [
                    'id' => $report->id,
                    'upvotes_count' => 0,
                    'downvotes_count' => 1,
                    'score' => -1,
                    'user_vote' => 'unfavorable',
                ],
            ]);

        $this->assertDatabaseHas('community_report_votes', [
            'community_report_id' => $report->id,
            'user_id' => $voter->id,
            'vote_type' => 'unfavorable',
        ]);
    }

    public function test_alternating_vote_updates_counters_atomically(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author);

        // 1. Voto favorável
        $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        // 2. Alterna para desfavorável
        $response = $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'unfavorable']);

        $response->assertStatus(200)
            ->assertJson([
                'action' => 'alternated',
                'report' => [
                    'upvotes_count' => 0,
                    'downvotes_count' => 1,
                    'score' => -1,
                    'user_vote' => 'unfavorable',
                ],
            ]);

        $this->assertEquals(1, CommunityReportVote::count());
        $this->assertEquals(2, CommunityReportVoteHistory::count());

        $this->assertDatabaseHas('community_report_vote_histories', [
            'action' => 'unfavorable',
            'previous_action' => 'favorable',
        ]);
    }

    public function test_toggling_same_vote_removes_it(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author);

        // 1. Voto favorável
        $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        // 2. Clica novamente em favorável (toggle)
        $response = $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        $response->assertStatus(200)
            ->assertJson([
                'action' => 'cancelled',
                'report' => [
                    'upvotes_count' => 0,
                    'downvotes_count' => 0,
                    'score' => 0,
                    'user_vote' => null,
                ],
            ]);

        $this->assertEquals(0, CommunityReportVote::count());
        $this->assertDatabaseHas('community_report_vote_histories', [
            'action' => 'cancelled',
            'previous_action' => 'favorable',
        ]);
    }

    public function test_explicit_delete_removes_vote(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor', 'eleitor@exemplo.com');
        $report = $this->createReport($author);

        $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'unfavorable']);

        $response = $this->actingAs($voter)->deleteJson("/api/reports/{$report->id}/votes");

        $response->assertStatus(200)
            ->assertJson([
                'action' => 'cancelled',
                'report' => [
                    'upvotes_count' => 0,
                    'downvotes_count' => 0,
                    'score' => 0,
                    'user_vote' => null,
                ],
            ]);

        $this->assertEquals(0, CommunityReportVote::count());
    }

    public function test_local_resident_vs_external_resident_weighting(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com', 'Recanto dos Fernandes');
        $localVoter = $this->createCitizen('Morador Local', 'local@exemplo.com', 'Recanto dos Fernandes');
        $externalVoter = $this->createCitizen('Morador Externo', 'externo@exemplo.com', 'Centro');
        $report = $this->createReport($author, 'Recanto dos Fernandes');

        // Morador local vota favorável
        $this->actingAs($localVoter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        $report->refresh();
        $this->assertEquals(1, $report->upvotes_count);
        $this->assertEquals(1, $report->local_upvotes_count);
        $this->assertEquals(1, $report->local_score);

        // Morador externo (outro bairro) vota favorável
        $this->actingAs($externalVoter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        $report->refresh();
        $this->assertEquals(2, $report->upvotes_count); // Geral aumentou
        $this->assertEquals(1, $report->local_upvotes_count); // Local permaneceu 1
        $this->assertEquals(1, $report->local_score); // Saldo local permaneceu 1
    }

    public function test_public_api_does_not_leak_nominal_list_of_voters(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter = $this->createCitizen('Eleitor Privado', 'privado@exemplo.com');
        $report = $this->createReport($author);

        $this->actingAs($voter)->postJson("/api/reports/{$report->id}/votes", ['type' => 'favorable']);

        $response = $this->getJson("/api/reports/{$report->id}");

        $response->assertStatus(200);
        $response->assertDontSee('privado@exemplo.com');
        $response->assertDontSee('Eleitor Privado');
        $this->assertArrayNotHasKey('votes', $response->json('data'));
        $this->assertArrayNotHasKey('vote_histories', $response->json('data'));
    }

    public function test_sorting_reports_by_most_supported(): void
    {
        $author = $this->createCitizen('Autor', 'autor@exemplo.com');
        $voter1 = $this->createCitizen('Eleitor 1', 'v1@exemplo.com');
        $voter2 = $this->createCitizen('Eleitor 2', 'v2@exemplo.com');

        $reportLow = $this->createReport($author, 'Centro');
        $reportHigh = $this->createReport($author, 'Recanto dos Fernandes');

        // reportHigh recebe 2 votos favoráveis
        $this->actingAs($voter1)->postJson("/api/reports/{$reportHigh->id}/votes", ['type' => 'favorable']);
        $this->actingAs($voter2)->postJson("/api/reports/{$reportHigh->id}/votes", ['type' => 'favorable']);

        // Listar com sort=most_supported
        $response = $this->getJson('/api/reports?sort=most_supported');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(2, $data);
        $this->assertEquals($reportHigh->id, $data[0]['id']);
        $this->assertEquals($reportLow->id, $data[1]['id']);
    }
}
